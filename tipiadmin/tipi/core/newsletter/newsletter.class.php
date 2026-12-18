<?php

use Tipi\Module\Newsletter\CampaignCopyName;
use Tipi\Module\Newsletter\ContactCsv;
use Tipi\Module\Newsletter\DeliveryQueue;
use Tipi\Module\Newsletter\MailDecorator;
use Tipi\Module\Newsletter\NewsletterSchema;
use Tipi\Module\Newsletter\Personalizer;
use Tipi\Module\Newsletter\SendThrottle;

class NewsletterModule
{
    /** Domyslne ustawienia mailingu — nadpisywane wpisami z bazy. */
    private const DEFAULT_SETTINGS = [
        'per_run' => SendThrottle::DEFAULT_PER_RUN,
        'per_hour' => SendThrottle::DEFAULT_PER_HOUR,
        'max_attempts' => 3,
        'from_name' => '',
        'reply_to' => '',
        'footer_text' => '',
        'unsubscribe_mailto' => '',
        'privacy_url' => '',
        'accent_color' => '#166075',
        'confirm_label' => 'Potwierdź zapis',
        'confirm_subject' => '',
    ];

    private array $errors = [];

    /** Powod, dla ktorego nie udalo sie zbudowac wiadomosci. */
    private ?string $lastBuildError = null;

    /** Id ostatnio utworzonego rekordu (uzywane po duplikowaniu kampanii). */
    private int $lastInsertedId = 0;

    /** @var array<string, string>|null */
    private ?array $settingsCache = null;

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getStats(): array
    {
        return [
            'subscribers' => $this->countTable('newsletter_subscribers'),
            'subscribers_active' => $this->countByStatus('newsletter_subscribers', 'active'),
            'subscribers_pending' => $this->countByStatus('newsletter_subscribers', 'pending'),
            'subscribers_unsubscribed' => $this->countByStatus('newsletter_subscribers', 'unsubscribed'),
            'groups' => $this->countTable('newsletter_groups'),
            'templates' => $this->countTable('newsletter_templates'),
            'campaigns_total' => $this->countTable('newsletter_campaigns'),
            'queue_pending' => $this->countByStatus('newsletter_queue_items', 'pending'),
            'queue_failed' => $this->countByStatus('newsletter_queue_items', 'failed'),
            'sent_last_hour' => $this->countSentLastHour(),
        ];
    }

    /**
     * @param array{group_id?: int, status?: string, search?: string, limit?: int} $filters
     */
    public function getSubscribers(array $filters = []): array
    {
        $conditions = [];
        $params = [];

        $groupId = (int) ($filters['group_id'] ?? 0);
        if ($groupId > 0) {
            $conditions[] = 'EXISTS (SELECT 1 FROM {prefix}newsletter_group_subscribers f WHERE f.subscriber_id = s.id AND f.group_id = ?)';
            $params[] = $groupId;
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && in_array($status, ['active', 'pending', 'unsubscribed', 'bounced'], true)) {
            $conditions[] = 's.status = ?';
            $params[] = $status;
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $conditions[] = '(s.email LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ? OR s.company LIKE ? OR s.outlet LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $limit = (int) ($filters['limit'] ?? 500);
        $limit = max(1, min(5000, $limit));

        $sql = "
            SELECT s.*, GROUP_CONCAT(DISTINCT g.name ORDER BY g.name SEPARATOR ', ') AS group_names
            FROM {prefix}newsletter_subscribers s
            LEFT JOIN {prefix}newsletter_group_subscribers gs ON gs.subscriber_id = s.id
            LEFT JOIN {prefix}newsletter_groups g ON g.id = gs.group_id
            {$where}
            GROUP BY s.id
            ORDER BY s.created_at DESC, s.id DESC
            LIMIT {$limit}
        ";

        return Db::fetchAll(Db::query($sql, $params));
    }

    public function countSubscribers(array $filters = []): int
    {
        $rows = $this->getSubscribers(array_merge($filters, ['limit' => 5000]));

        return count($rows);
    }

    public function getActiveSubscribers(): array
    {
        return Db::fetchAll(Db::select('newsletter_subscribers', ['status' => 'active'], '*', 'email ASC'));
    }

    public function getSubscriber(int $id): array
    {
        if ($id <= 0) {
            return $this->defaultSubscriber();
        }

        $row = Db::fetch(Db::select('newsletter_subscribers', ['id' => $id], '*', null, '1'));
        return $row === false ? $this->defaultSubscriber() : $row;
    }

    /**
     * Licznik subskrybentow w grupie.
     *
     * Wczesniej COUNT liczyl wiersze tabeli pivot, wiec po usunieciu
     * subskrybenta grupa pokazywala 3 przy liscie 2 pozycji. INNER JOIN na
     * subskrybentach liczy tylko realnie istniejace kontakty, a kolumna
     * active_count mowi, ilu z nich faktycznie dostanie wysylke.
     */
    public function getGroups(): array
    {
        $sql = "
            SELECT g.*,
                   COUNT(DISTINCT s.id) AS subscribers_count,
                   COUNT(DISTINCT CASE WHEN s.status = 'active' THEN s.id END) AS active_count
            FROM {prefix}newsletter_groups g
            LEFT JOIN {prefix}newsletter_group_subscribers gs ON gs.group_id = g.id
            LEFT JOIN {prefix}newsletter_subscribers s ON s.id = gs.subscriber_id
            GROUP BY g.id
            ORDER BY g.name ASC
        ";

        return Db::fetchAll(Db::query($sql));
    }

    /**
     * Sprzatanie osierocony wpisow pivot — wywolywane recznie z panelu.
     *
     * @return array{group_links: int, queue_items: int, logs: int}
     */
    public function repairCounters(): array
    {
        $removed = NewsletterSchema::pruneOrphans();

        tipi::setMsg(
            'Naprawa licznikow: usunieto ' . (int) $removed['group_links'] . ' osieroconych przypisan do grup i '
            . (int) $removed['queue_items'] . ' pozycji kolejki bez kampanii.',
            Tipi::MSG_SUCCESS
        );

        return $removed;
    }

    public function findGroupBySlug(string $slug): ?array
    {
        $slug = $this->slugify($slug);
        if ($slug === '') {
            return null;
        }

        $row = Db::fetch(Db::select('newsletter_groups', ['slug' => $slug], '*', 'id ASC', '1'));

        return $row === false ? null : $row;
    }

    /**
     * Grupa po nazwie, zakladana gdy nie istnieje — potrzebne przy imporcie CSV,
     * gdzie kolumna "grupa" zawiera nazwy, nie identyfikatory.
     */
    public function resolveGroupIdByName(string $name, bool $createMissing = true): int
    {
        $name = trim($name);
        if ($name === '') {
            return 0;
        }

        $existing = Db::fetch(Db::select('newsletter_groups', ['name' => $name], 'id', 'id ASC', '1'));
        if ($existing !== false) {
            return (int) $existing['id'];
        }

        $bySlug = $this->findGroupBySlug($name);
        if ($bySlug !== null) {
            return (int) $bySlug['id'];
        }

        if (!$createMissing) {
            return 0;
        }

        Db::insert('newsletter_groups', [
            'name' => $name,
            'slug' => $this->generateUniqueGroupSlug($this->slugify($name)),
            'description' => 'Grupa utworzona automatycznie przy imporcie CSV.',
            'status' => 1,
        ]);

        return (int) Db::lastInsertId();
    }

    public function getActiveGroups(): array
    {
        return Db::fetchAll(Db::select('newsletter_groups', ['status' => 1], '*', 'name ASC'));
    }

    public function getGroup(int $id): array
    {
        if ($id <= 0) {
            return $this->defaultGroup();
        }

        $row = Db::fetch(Db::select('newsletter_groups', ['id' => $id], '*', null, '1'));
        return $row === false ? $this->defaultGroup() : $row;
    }

    public function getSubscriberGroupIds(int $subscriberId): array
    {
        $rows = Db::fetchAll(Db::select('newsletter_group_subscribers', ['subscriber_id' => $subscriberId], 'group_id'));
        return array_map(static fn(array $row): int => (int) $row['group_id'], $rows);
    }

    public function getTemplates(): array
    {
        return Db::fetchAll(Db::select('newsletter_templates', null, '*', 'is_default DESC, updated_at DESC, id DESC'));
    }

    public function getActiveTemplates(): array
    {
        return Db::fetchAll(Db::select('newsletter_templates', ['status' => 'active'], '*', 'is_default DESC, name ASC'));
    }

    public function getTemplate(int $id): array
    {
        if ($id <= 0) {
            return $this->defaultTemplate();
        }

        $row = Db::fetch(Db::select('newsletter_templates', ['id' => $id], '*', null, '1'));
        return $row === false ? $this->defaultTemplate() : $row;
    }

    public function getCampaigns(): array
    {
        $sql = "
            SELECT c.*,
                   t.name AS template_name,
                   COUNT(q.id) AS queue_items_total,
                   SUM(CASE WHEN q.status = 'pending' THEN 1 ELSE 0 END) AS queue_pending,
                   SUM(CASE WHEN q.status = 'sent' THEN 1 ELSE 0 END) AS queue_sent,
                   SUM(CASE WHEN q.status = 'failed' THEN 1 ELSE 0 END) AS queue_failed
            FROM {prefix}newsletter_campaigns c
            LEFT JOIN {prefix}newsletter_templates t ON t.id = c.template_id
            LEFT JOIN {prefix}newsletter_queue_items q ON q.campaign_id = c.id
            GROUP BY c.id
            ORDER BY c.created_at DESC, c.id DESC
        ";

        return Db::fetchAll(Db::query($sql));
    }

    public function getCampaign(int $id): array
    {
        if ($id <= 0) {
            return $this->defaultCampaign();
        }

        $row = Db::fetch(Db::select('newsletter_campaigns', ['id' => $id], '*', null, '1'));
        if ($row === false) {
            return $this->defaultCampaign();
        }

        $row['target_filter'] = $row['target_filter'] ?? '';
        return $row;
    }

    public function getCampaignTargetFilter(array $campaign): array
    {
        return $this->decodeTargetFilter((string) ($campaign['target_filter'] ?? ''));
    }

    public function describeCampaignTarget(array $campaign): string
    {
        $targetType = (string) ($campaign['target_type'] ?? 'manual');
        $filter = $this->getCampaignTargetFilter($campaign);

        if ($targetType === 'all') {
            return 'Wszyscy aktywni subskrybenci';
        }

        if ($targetType === 'group') {
            $groupIds = $this->normalizeGroupIds($filter['group_ids'] ?? []);
            if ($groupIds === []) {
                return 'Brak wybranych grup';
            }

            [$placeholders, $params] = $this->buildInClause($groupIds);
            $rows = Db::fetchAll(Db::query('SELECT name FROM {prefix}newsletter_groups WHERE id IN (' . $placeholders . ') ORDER BY name ASC', $params));
            return implode(', ', array_map(static fn(array $row): string => (string) $row['name'], $rows));
        }

        if ($targetType === 'subscriber') {
            $subscriberIds = $this->normalizeIntIds($filter['subscriber_ids'] ?? []);
            return $subscriberIds === [] ? 'Brak wybranych subskrybentow' : 'Wybrani subskrybenci: ' . count($subscriberIds);
        }

        $emails = (string) ($filter['manual_emails'] ?? '');
        [$valid] = $this->parseEmails($emails);
        return $valid === [] ? 'Brak recznie wpisanych adresow' : 'Reczne adresy: ' . count($valid);
    }

    public function getQueueItems(int $limit = 100): array
    {
        $limit = max(1, min(500, $limit));
        $sql = "
            SELECT q.*, c.name AS campaign_name, s.first_name, s.last_name
            FROM {prefix}newsletter_queue_items q
            LEFT JOIN {prefix}newsletter_campaigns c ON c.id = q.campaign_id
            LEFT JOIN {prefix}newsletter_subscribers s ON s.id = q.subscriber_id
            ORDER BY q.created_at DESC, q.id DESC
            LIMIT {$limit}
        ";

        return Db::fetchAll(Db::query($sql));
    }

    public function saveBulk(): bool
    {
        $this->errors = [];
        if (!$this->validatePost($_POST)) {
            return false;
        }

        [$emails, $invalid] = $this->parseEmails((string) ($_POST['emails'] ?? ''));
        if ($emails === []) {
            $this->errors[] = 'Podaj co najmniej jeden poprawny adres e-mail.';
            return false;
        }

        $groupIds = $this->normalizeGroupIds($_POST['group_ids'] ?? []);
        $payload = $this->buildSubscriberPayload($_POST, false);
        $created = 0;
        $updated = 0;

        foreach ($emails as $email) {
            $existing = $this->findSubscriberByEmail($email);
            if ($existing !== null) {
                // Import zbiorczy nie zmienia wcześniejszych zgód ani statusów.
                if (($existing['status'] ?? '') !== 'active') {
                    continue;
                }
                $subscriberId = (int) $existing['id'];
                $updated++;
            } else {
                // Token wypisu od razu — bez niego pierwszy mail nie ma
                // czym wypelnic {{unsubscribe_url}} ani List-Unsubscribe.
                if (!Db::insert('newsletter_subscribers', array_merge($payload, [
                    'email' => $email,
                    'unsubscribe_token' => $this->generateToken(),
                ]))) {
                    $this->errors[] = 'Nie zapisano kontaktu. Sprawdź log bazy danych.';
                    return false;
                }
                $subscriberId = (int) Db::lastInsertId();
                $created++;
            }

            $this->attachSubscriberGroups($subscriberId, $groupIds);
        }

        $summary = 'Newsletter: dodano ' . $created . ', zaktualizowano ' . $updated . ' adresow.';
        if ($invalid !== []) {
            $summary .= ' Pominiete niepoprawne: ' . implode(', ', $invalid) . '.';
        }

        tipi::setMsg($summary, Tipi::MSG_SUCCESS);
        return true;
    }

    public function saveSubscriber(): bool
    {
        $this->errors = [];
        if (!$this->validatePost($_POST)) {
            return false;
        }

        $id = (int) ($_POST['id'] ?? 0);
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->errors[] = 'Podaj poprawny adres e-mail.';
            return false;
        }

        $existing = $this->findSubscriberByEmail($email);
        if ($existing !== null && (int) $existing['id'] !== $id) {
            $this->errors[] = 'Taki adres e-mail juz istnieje w bazie newslettera.';
            return false;
        }

        $payload = $this->buildSubscriberPayload($_POST, true);
        $payload['email'] = $email;
        if ($id > 0) {
            Db::update('newsletter_subscribers', $payload, ['id' => $id]);
            $subscriberId = $id;
        } else {
            Db::insert('newsletter_subscribers', $payload);
            $subscriberId = (int) Db::lastInsertId();
        }

        $this->syncSubscriberGroups($subscriberId, $this->normalizeGroupIds($_POST['group_ids'] ?? []));
        tipi::setMsg('Subskrybent został zapisany.', Tipi::MSG_SUCCESS);
        return true;
    }

    public function deleteSubscriber(int $id): bool
    {
        if ($id <= 0) {
            $this->errors = ['Nieprawidlowy identyfikator subskrybenta.'];
            return false;
        }

        Db::delete('newsletter_group_subscribers', ['subscriber_id' => $id]);
        Db::delete('newsletter_subscribers', ['id' => $id]);
        tipi::setMsg('Subskrybent został usunięty.', Tipi::MSG_SUCCESS);
        return true;
    }

    public function saveGroup(): bool
    {
        $this->errors = [];
        if (!$this->validatePost($_POST)) {
            return false;
        }

        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '') {
            $this->errors[] = 'Podaj nazwe grupy.';
            return false;
        }

        $slug = trim((string) ($_POST['slug'] ?? ''));
        $slug = $slug !== '' ? $this->slugify($slug) : $this->slugify($name);
        $slug = $this->generateUniqueGroupSlug($slug, $id);

        $payload = [
            'name' => $name,
            'slug' => $slug,
            'description' => $this->normalizeNullable($_POST['description'] ?? ''),
            'status' => !empty($_POST['status']) ? 1 : 0,
        ];

        if ($id > 0) {
            Db::update('newsletter_groups', $payload, ['id' => $id]);
        } else {
            Db::insert('newsletter_groups', $payload);
        }

        tipi::setMsg('Grupa newslettera została zapisana.', Tipi::MSG_SUCCESS);
        return true;
    }

    public function deleteGroup(int $id): bool
    {
        if ($id <= 0) {
            $this->errors = ['Nieprawidlowy identyfikator grupy.'];
            return false;
        }

        Db::delete('newsletter_group_subscribers', ['group_id' => $id]);
        Db::delete('newsletter_groups', ['id' => $id]);
        tipi::setMsg('Grupa newslettera została usunięta.', Tipi::MSG_SUCCESS);
        return true;
    }

    public function saveTemplate(): bool
    {
        $this->errors = [];
        if (!$this->validatePost($_POST)) {
            return false;
        }

        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $subject = trim((string) ($_POST['subject'] ?? ''));
        $bodyHtml = trim((string) ($_POST['body_html'] ?? ''));

        if ($name === '' || $subject === '' || $bodyHtml === '') {
            $this->errors[] = 'Uzupelnij nazwe, temat i tresc HTML szablonu.';
            return false;
        }

        $isDefault = !empty($_POST['is_default']) ? 1 : 0;
        if ($isDefault === 1) {
            Db::query('UPDATE {prefix}newsletter_templates SET is_default = 0');
        }

        $payload = [
            'name' => $name,
            'subject' => $subject,
            'body_html' => $bodyHtml,
            'body_text' => $this->normalizeNullable($_POST['body_text'] ?? ''),
            'is_default' => $isDefault,
            'status' => $this->normalizeTemplateStatus((string) ($_POST['status'] ?? 'active')),
        ];

        if ($id > 0) {
            Db::update('newsletter_templates', $payload, ['id' => $id]);
        } else {
            Db::insert('newsletter_templates', $payload);
        }

        tipi::setMsg('Szablon newslettera został zapisany.', Tipi::MSG_SUCCESS);
        return true;
    }

    public function deleteTemplate(int $id): bool
    {
        if ($id <= 0) {
            $this->errors = ['Nieprawidlowy identyfikator szablonu.'];
            return false;
        }

        Db::query('UPDATE {prefix}newsletter_campaigns SET template_id = NULL WHERE template_id = ?', [$id]);
        Db::delete('newsletter_templates', ['id' => $id]);
        tipi::setMsg('Szablon newslettera został usunięty.', Tipi::MSG_SUCCESS);
        return true;
    }

    public function saveCampaign(): bool
    {
        $this->errors = [];
        if (!$this->validatePost($_POST)) {
            return false;
        }

        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $targetType = $this->normalizeTargetType((string) ($_POST['target_type'] ?? 'manual'));

        if ($name === '') {
            $this->errors[] = 'Podaj nazwe kampanii.';
            return false;
        }

        $targetFilter = $this->buildTargetFilterFromPost($targetType, $_POST);
        if ($targetFilter === null) {
            return false;
        }

        $replyTo = trim((string) ($_POST['reply_to'] ?? ''));
        if ($replyTo !== '' && !filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $this->errors[] = 'Adres Reply-To jest niepoprawny.';
            return false;
        }

        $templateId = (int) ($_POST['template_id'] ?? 0);
        $payload = [
            'name' => $name,
            'template_id' => $templateId > 0 ? $templateId : null,
            'target_type' => $targetType,
            'target_filter' => json_encode($targetFilter, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'subject_override' => $this->normalizeNullable($_POST['subject_override'] ?? ''),
            'body_html_override' => $this->normalizeNullable($_POST['body_html_override'] ?? ''),
            'body_text_override' => $this->normalizeNullable($_POST['body_text_override'] ?? ''),
            'status' => $this->normalizeCampaignStatus((string) ($_POST['status'] ?? 'draft')),
            'scheduled_at' => $this->normalizeDateTime($_POST['scheduled_at'] ?? ''),
            'from_name' => $this->normalizeNullable($_POST['from_name'] ?? ''),
            'reply_to' => $this->normalizeNullable($replyTo),
            'attachments' => $this->normalizeNullable($_POST['attachments'] ?? ''),
            'footer_text' => $this->normalizeNullable($_POST['footer_text'] ?? ''),
        ];

        if ($id > 0) {
            Db::update('newsletter_campaigns', $payload, ['id' => $id]);
        } else {
            Db::insert('newsletter_campaigns', $payload);
            $id = (int) Db::lastInsertId();
        }

        tipi::setMsg('Kampania newslettera została zapisana.', Tipi::MSG_SUCCESS);
        return true;
    }

    /**
     * Kampania wraz z trescia szablonu — potrzebne przy wysylce testowej
     * i podgladzie, gdzie nie ma pozycji kolejki.
     */
    public function getCampaignWithTemplate(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $row = Db::fetch(Db::query(
            "SELECT c.*,
                    c.id AS campaign_id,
                    c.from_name AS campaign_from_name,
                    c.reply_to AS campaign_reply_to,
                    c.attachments AS campaign_attachments,
                    c.footer_text AS campaign_footer_text,
                    t.subject AS template_subject,
                    t.body_html AS template_body_html,
                    t.body_text AS template_body_text
             FROM {prefix}newsletter_campaigns c
             LEFT JOIN {prefix}newsletter_templates t ON t.id = c.template_id
             WHERE c.id = ?
             LIMIT 1",
            [$id]
        ));

        return $row === false ? null : $row;
    }

    /**
     * Czy kampania ma temat i tresc? Lepiej powiedziec to przy kolejkowaniu
     * niz wygenerowac kilkadziesiat pozycji "failed" w cronie.
     */
    private function validateCampaignContent(array $campaign): ?string
    {
        $subject = trim((string) ($campaign['subject_override'] ?? '')) !== ''
            ? trim((string) $campaign['subject_override'])
            : trim((string) ($campaign['template_subject'] ?? ''));

        $body = trim((string) ($campaign['body_html_override'] ?? '')) !== ''
            ? trim((string) $campaign['body_html_override'])
            : trim((string) ($campaign['template_body_html'] ?? ''));

        if ($body === '') {
            $body = trim((string) ($campaign['body_text_override'] ?? ''));
        }
        if ($body === '') {
            $body = trim((string) ($campaign['template_body_text'] ?? ''));
        }

        // Kampania z listy nie ma dociaganych kolumn szablonu — dociagamy.
        // array_key_exists, nie isset: przy kampanii bez szablonu LEFT JOIN
        // zwraca template_subject = NULL, a isset(null) dalo by rekurencje.
        if (($subject === '' || $body === '')
            && (int) ($campaign['id'] ?? 0) > 0
            && !array_key_exists('template_subject', $campaign)
        ) {
            $full = $this->getCampaignWithTemplate((int) $campaign['id']);
            if ($full !== null && array_key_exists('template_subject', $full)) {
                return $this->validateCampaignContent($full);
            }
        }

        if ($subject === '') {
            return 'Kampania nie ma tematu — uzupelnij temat w szablonie albo pole "Temat override".';
        }

        if ($body === '') {
            return 'Kampania nie ma tresci — wybierz szablon albo wpisz HTML override.';
        }

        if ($this->resolveSenderAddress() === null) {
            return 'Brak adresu nadawcy. Uzupelnij Ustawienia -> Poczta SMTP (nadawca) albo e-mail kontaktowy strony.';
        }

        return null;
    }

    public function deleteCampaign(int $id): bool
    {
        if ($id <= 0) {
            $this->errors = ['Nieprawidlowy identyfikator kampanii.'];
            return false;
        }

        Db::delete('newsletter_queue_items', ['campaign_id' => $id]);
        Db::delete('newsletter_campaigns', ['id' => $id]);
        tipi::setMsg('Kampania newslettera została usunięta.', Tipi::MSG_SUCCESS);
        return true;
    }

    public function queueCampaign(int $id): bool
    {
        $this->errors = [];
        $campaign = $this->getCampaign($id);

        if ((int) ($campaign['id'] ?? 0) <= 0) {
            $this->errors[] = 'Nie znaleziono kampanii.';
            return false;
        }

        if (($campaign['status'] ?? 'draft') === 'sent') {
            $this->errors[] = 'Wyslana kampania nie moze zostac ponownie zakolejkowana — jej kolejka jest historia wysylki. '
                . 'Uzyj przycisku "Duplikuj kampanie" (ikona kopii), zeby wyslac te sama tresc ponownie lub do innej listy.';
            return false;
        }

        // Kolejkowanie bez tresci konczylo sie seria "failed" dopiero w cronie.
        $contentError = $this->validateCampaignContent($campaign);
        if ($contentError !== null) {
            $this->errors[] = $contentError;
            return false;
        }

        $recipients = $this->resolveCampaignRecipients($campaign);
        if ($recipients === []) {
            $this->errors[] = 'Kampania nie ma zadnych poprawnych odbiorcow (licza sie tylko kontakty aktywne).';
            return false;
        }

        if (!DeliveryQueue::enqueue($id, $recipients)) {
            $this->errors[] = 'Nie można zastąpić kolejki. Sprawdź stan kampanii lub utwórz kopię.';
            return false;
        }

        $settings = $this->getSettings();
        $estimate = SendThrottle::estimate(
            count($recipients),
            (int) $settings['per_run'],
            (int) $settings['per_hour']
        );

        $this->log($id, null, null, 'queued', 'Zakolejkowano ' . count($recipients) . ' odbiorcow.');

        $schedule = trim((string) ($campaign['scheduled_at'] ?? ''));
        $scheduleNote = ($schedule !== '' && strtotime($schedule) > time())
            ? ' Wysylka startuje ' . $schedule . '.'
            : ' Wysylka startuje przy najblizszym przebiegu crona.';

        tipi::setMsg(
            'Kampania została dodana do kolejki. Odbiorcy: ' . count($recipients) . '.'
            . $scheduleNote . ' Szacowany czas domkniecia: ' . $estimate['label'] . '.',
            Tipi::MSG_SUCCESS
        );

        return true;
    }

    /**
     * Kopia kampanii jako nowy szkic.
     *
     * Wyslanej kampanii nie kolejkujemy ponownie: jej kolejka jest historia
     * wysylki, a nadpisanie jej zatarloby slad, komu i kiedy cos poszlo.
     * Najczesciej potrzebuje tego samego maila do innej listy
     * (najpierw uczestnicy, potem partnerzy) — do tego sluzy kopia.
     */
    public function duplicateCampaign(int $id): bool
    {
        $this->errors = [];
        $campaign = $this->getCampaign($id);

        if ((int) ($campaign['id'] ?? 0) <= 0) {
            $this->errors[] = 'Nie znaleziono kampanii.';
            return false;
        }

        // "Kopia Xx (2)" zamiast "Kopia Kopia Xx".
        $newName = CampaignCopyName::next((string) ($campaign['name'] ?? ''));

        Db::insert('newsletter_campaigns', [
            'name' => $newName,
            'template_id' => ($campaign['template_id'] ?? null) ?: null,
            'target_type' => $this->normalizeTargetType((string) ($campaign['target_type'] ?? 'manual')),
            'target_filter' => (string) ($campaign['target_filter'] ?? ''),
            'subject_override' => $this->normalizeNullable($campaign['subject_override'] ?? ''),
            'body_html_override' => $this->normalizeNullable($campaign['body_html_override'] ?? ''),
            'body_text_override' => $this->normalizeNullable($campaign['body_text_override'] ?? ''),
            'from_name' => $this->normalizeNullable($campaign['from_name'] ?? ''),
            'reply_to' => $this->normalizeNullable($campaign['reply_to'] ?? ''),
            'attachments' => $this->normalizeNullable($campaign['attachments'] ?? ''),
            'footer_text' => $this->normalizeNullable($campaign['footer_text'] ?? ''),
            // Kopia zawsze startuje jako szkic bez terminu — nikt nie chce,
            // zeby duplikat wyszedl sam z odziedziczona data z przeszlosci.
            'status' => 'draft',
            'scheduled_at' => null,
        ]);

        $newId = (int) Db::lastInsertId();
        if ($newId <= 0) {
            $this->errors[] = 'Nie udalo sie utworzyc kopii kampanii.';
            return false;
        }

        $this->lastInsertedId = $newId;
        $this->log($newId, null, null, 'queued', 'Utworzono jako kopie kampanii ID ' . $id . '.');

        tipi::setMsg(
            'Utworzono kopie kampanii: "' . $newName . '". Sprawdz odbiorcow i tresc, potem zakolejkuj wysylke.',
            Tipi::MSG_SUCCESS
        );

        return true;
    }

    /**
     * Identyfikator ostatnio utworzonego rekordu — kontroler przekierowuje
     * na edycje swiezej kopii.
     */
    public function getLastInsertedId(): int
    {
        return $this->lastInsertedId;
    }

    /**
     * Wycofanie kampanii z kolejki — pozycje oczekujace dostaja status
     * cancelled, wiec cron ich nie podejmie. Juz wyslane zostaja w historii.
     */
    public function cancelCampaign(int $id): bool
    {
        $this->errors = [];
        $campaign = $this->getCampaign($id);

        if ((int) ($campaign['id'] ?? 0) <= 0) {
            $this->errors[] = 'Nie znaleziono kampanii.';
            return false;
        }

        $statement = Db::query(
            "UPDATE {prefix}newsletter_queue_items
             SET status = 'cancelled', last_error = 'Kampania wstrzymana w panelu.'
             WHERE campaign_id = ? AND status = 'pending'",
            [$id]
        );
        $cancelled = Db::rowCount($statement);

        Db::update('newsletter_campaigns', [
            'status' => 'cancelled',
            'cancelled_at' => date('Y-m-d H:i:s'),
        ], ['id' => $id]);

        $this->log($id, null, null, 'cancelled', 'Wstrzymano kampanie, anulowano ' . $cancelled . ' pozycji kolejki.');

        tipi::setMsg(
            'Kampania została wstrzymana. Anulowano pozycji w kolejce: ' . $cancelled . '.',
            Tipi::MSG_SUCCESS
        );

        return true;
    }

    /**
     * Czyszczenie kolejki kampanii — kasuje pozycje nieodeslane.
     */
    public function clearQueue(int $id): bool
    {
        $this->errors = [];

        if ($id <= 0) {
            $this->errors[] = 'Nieprawidlowy identyfikator kampanii.';
            return false;
        }

        $statement = Db::query(
            "DELETE FROM {prefix}newsletter_queue_items
             WHERE campaign_id = ? AND status IN ('pending','failed','cancelled')",
            [$id]
        );
        $removed = Db::rowCount($statement);

        DeliveryQueue::refreshCampaign($id);
        $this->log($id, null, null, 'cancelled', 'Wyczyszczono kolejke: ' . $removed . ' pozycji.');

        tipi::setMsg('Kolejka kampanii została wyczyszczona. Usunięto pozycji: ' . $removed . '.', Tipi::MSG_SUCCESS);

        return true;
    }

    /**
     * Ponowna proba dla pozycji, ktore sie nie udaly (np. po naprawie SMTP).
     */
    public function retryFailedQueue(int $id): bool
    {
        $this->errors = [];

        if ($id <= 0) {
            $this->errors[] = 'Nieprawidlowy identyfikator kampanii.';
            return false;
        }

        $statement = Db::query(
            "UPDATE {prefix}newsletter_queue_items
             SET status = 'pending', attempts = 0, last_error = NULL, locked_at = NULL
             WHERE campaign_id = ? AND status = 'failed'
             AND campaign_id IN (SELECT id FROM {prefix}newsletter_campaigns WHERE status IN ('queued','sending'))",
            [$id]
        );
        if (!$statement) {
            $this->errors[] = 'Nie udało się ponowić wysyłki.';
            return false;
        }
        $retried = Db::rowCount($statement);

        if ($retried > 0) {
            DeliveryQueue::refreshCampaign($id);
        }

        tipi::setMsg('Do ponownej wysylki wrocilo pozycji: ' . $retried . '.', Tipi::MSG_SUCCESS);

        return true;
    }

    /**
     * Wysylka testowa kampanii na wskazany adres.
     *
     * Nie rusza kolejki ani statusu kampanii — to podglad przed wysylka do
     * grupy. Dane personalizacji sa przykladowe, zeby bylo widac, co trafi
     * do odbiorcy w miejscu znacznikow.
     */
    public function sendTestMail(int $campaignId, string $email): bool
    {
        $this->errors = [];

        if (!$this->validatePost($_POST)) {
            return false;
        }

        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->errors[] = 'Podaj poprawny adres do wysylki testowej.';
            return false;
        }

        $campaign = $this->getCampaignWithTemplate($campaignId);
        if ($campaign === null) {
            $this->errors[] = 'Nie znaleziono kampanii.';
            return false;
        }

        $contentError = $this->validateCampaignContent($campaign);
        if ($contentError !== null) {
            $this->errors[] = $contentError;
            return false;
        }

        // Jesli adres jest w bazie, bierzemy jego realne dane — wtedy test
        // pokazuje dokladnie to, co dostanie ten kontakt.
        $subscriber = $this->findSubscriberByEmail($email) ?? [];
        $item = array_merge($campaign, [
            'email' => $email,
            'subscriber_id' => isset($subscriber['id']) ? (int) $subscriber['id'] : null,
            'first_name' => $subscriber['first_name'] ?? 'Imie',
            'last_name' => $subscriber['last_name'] ?? 'Nazwisko',
            'company' => $subscriber['company'] ?? 'Przykladowa Firma',
            'outlet' => $subscriber['outlet'] ?? 'Przykladowa Redakcja',
            'role' => $subscriber['role'] ?? '',
            'phone' => $subscriber['phone'] ?? '',
            'custom_fields' => $subscriber['custom_fields'] ?? null,
            'unsubscribe_token' => $subscriber['unsubscribe_token'] ?? null,
        ]);

        $mailData = $this->buildQueueMailData($item);
        if ($mailData === null) {
            $this->errors[] = $this->lastBuildError ?? 'Nie udalo sie zbudowac wiadomosci testowej.';
            return false;
        }

        $mailData['tytul'] = '[TEST] ' . $mailData['tytul'];

        if (!Wind::sendMail($mailData)) {
            $reason = Wind::getLastMailError() ?? 'Serwer SMTP odrzucil wysylke.';
            $this->errors[] = 'Wysylka testowa nie powiodla sie: ' . $reason;
            $this->log($campaignId, null, $email, 'failed', 'Test: ' . $reason);
            return false;
        }

        Db::update('newsletter_campaigns', ['test_sent_at' => date('Y-m-d H:i:s')], ['id' => $campaignId]);
        $this->log($campaignId, isset($subscriber['id']) ? (int) $subscriber['id'] : null, $email, 'test', 'Wyslano wiadomosc testowa.');

        tipi::setMsg('Wiadomość testowa została wysłana na ' . $email . '. Sprawdź też folder Spam.', Tipi::MSG_SUCCESS);

        return true;
    }

    /**
     * Jedna porcja wysylki.
     *
     * @param int|null $limit null = limit z ustawien modulu
     * @return array{processed: int, sent: int, failed: int, throttled: bool, limit: int, message: string}
     */
    public function processQueueBatch(?int $limit = null, bool $ignoreSchedule = false): array
    {
        $settings = $this->getSettings();
        $perRun = $limit !== null ? $limit : (int) $settings['per_run'];
        $perHour = (int) $settings['per_hour'];
        $sentLastHour = $this->countSentLastHour();

        $allowance = SendThrottle::allowance($perRun, $perHour, $sentLastHour);

        $summary = [
            'processed' => 0,
            'sent' => 0,
            'failed' => 0,
            'throttled' => false,
            'limit' => $allowance,
            'message' => '',
        ];

        if ($allowance <= 0) {
            $summary['throttled'] = true;
            $summary['message'] = SendThrottle::describeBlock($perHour, $sentLastHour);

            return $summary;
        }

        $maxAttempts = max(1, (int) $settings['max_attempts']);
        $scheduleFilter = $ignoreSchedule ? '' : "              AND (c.scheduled_at IS NULL OR c.scheduled_at <= NOW())\n";

        $sql = "
            SELECT q.*,
                   c.name AS campaign_name,
                   c.status AS campaign_status,
                   c.scheduled_at,
                   c.subject_override,
                   c.body_html_override,
                   c.body_text_override,
                   c.from_name AS campaign_from_name,
                   c.reply_to AS campaign_reply_to,
                   c.attachments AS campaign_attachments,
                   c.footer_text AS campaign_footer_text,
                   t.subject AS template_subject,
                   t.body_html AS template_body_html,
                   t.body_text AS template_body_text,
                   s.first_name,
                   s.last_name,
                   s.company,
                   s.outlet,
                   s.role,
                   s.phone,
                   s.custom_fields,
                   s.status AS subscriber_status,
                   s.bounce_count,
                   s.unsubscribe_token
            FROM {prefix}newsletter_queue_items q
            LEFT JOIN {prefix}newsletter_campaigns c ON c.id = q.campaign_id
            LEFT JOIN {prefix}newsletter_templates t ON t.id = c.template_id
            LEFT JOIN {prefix}newsletter_subscribers s ON s.id = q.subscriber_id
            WHERE q.status = 'pending'
              AND q.attempts < {$maxAttempts}
              AND (c.id IS NULL OR c.status IN ('queued','sending'))
{$scheduleFilter}              ORDER BY COALESCE(c.scheduled_at, q.created_at) ASC, q.id ASC
            LIMIT {$allowance}
        ";

        $items = Db::fetchAll(Db::query($sql));

        foreach ($items as $item) {
            $queueId = (int) ($item['id'] ?? 0);
            $campaignId = (int) ($item['campaign_id'] ?? 0);
            $subscriberId = (int) ($item['subscriber_id'] ?? 0);
            $email = (string) ($item['email'] ?? '');

            if (!DeliveryQueue::claim($queueId)) {
                continue;
            }

            $summary['processed']++;
            if (!DeliveryQueue::canDeliver($queueId)) {
                DeliveryQueue::refreshCampaign($campaignId);
                continue;
            }

            $mailData = $this->buildQueueMailData($item);
            if ($mailData === null) {
                $reason = $this->lastBuildError ?? 'Brak poprawnej konfiguracji nadawcy lub tresci maila.';
                $this->markQueueFailed($queueId, $reason);
                $this->log($campaignId, $subscriberId ?: null, $email, 'failed', $reason);
                $summary['failed']++;
                DeliveryQueue::refreshCampaign($campaignId);
                continue;
            }

            if (Wind::sendMail($mailData)) {
                Db::update('newsletter_queue_items', [
                    'status' => 'sent',
                    'sent_at' => date('Y-m-d H:i:s'),
                    'last_error' => null,
                ], ['id' => $queueId]);

                if ($subscriberId > 0) {
                    Db::update('newsletter_subscribers', ['last_sent_at' => date('Y-m-d H:i:s')], ['id' => $subscriberId]);
                }

                $this->log($campaignId, $subscriberId ?: null, $email, 'sent', null);
                $summary['sent']++;
            } else {
                // Realny komunikat SMTP zamiast "Wind::sendMail zwrocil blad".
                $reason = Wind::getLastMailError() ?? 'Serwer SMTP odrzucil wysylke bez komunikatu.';
                $this->markQueueFailed($queueId, $reason);
                $this->registerFailure($subscriberId, $email, $reason);
                $this->log($campaignId, $subscriberId ?: null, $email, $this->looksLikeBounce($reason) ? 'bounced' : 'failed', $reason);
                $summary['failed']++;
            }

            if ($campaignId > 0) {
                DeliveryQueue::refreshCampaign($campaignId);
            }
        }

        return $summary;
    }

    /**
     * Wysylka reczna z panelu — kilka porcji pod rzad, ale wciaz w limitach.
     *
     * @return array{processed: int, sent: int, failed: int, rounds: int, throttled: bool, message: string}
     */
    public function processQueueNow(?int $batchSize = null, int $maxRounds = 20): array
    {
        $maxRounds = max(1, min(100, $maxRounds));

        $summary = [
            'processed' => 0,
            'sent' => 0,
            'failed' => 0,
            'rounds' => 0,
            'throttled' => false,
            'message' => '',
        ];

        for ($round = 0; $round < $maxRounds; $round++) {
            $batch = $this->processQueueBatch($batchSize);

            $summary['processed'] += (int) ($batch['processed'] ?? 0);
            $summary['sent'] += (int) ($batch['sent'] ?? 0);
            $summary['failed'] += (int) ($batch['failed'] ?? 0);

            if (!empty($batch['throttled'])) {
                $summary['throttled'] = true;
                $summary['message'] = (string) ($batch['message'] ?? '');
                break;
            }

            $summary['rounds']++;

            if ((int) ($batch['processed'] ?? 0) < (int) ($batch['limit'] ?? 1)) {
                break;
            }
        }

        return $summary;
    }

    /**
     * Twarde odrzucenie adresu (nieistniejaca skrzynka) oznaczamy jako bounce,
     * zeby kolejne kampanie nie psuly reputacji domeny.
     */
    private function registerFailure(int $subscriberId, string $email, string $reason): void
    {
        if ($subscriberId <= 0 || !$this->looksLikeBounce($reason)) {
            return;
        }

        $row = Db::fetch(Db::select('newsletter_subscribers', ['id' => $subscriberId], 'bounce_count', null, '1'));
        $bounces = (int) ($row['bounce_count'] ?? 0) + 1;

        $payload = ['bounce_count' => $bounces];
        if ($bounces >= 2) {
            $payload['status'] = 'bounced';
        }

        Db::update('newsletter_subscribers', $payload, ['id' => $subscriberId]);
    }

    private function looksLikeBounce(string $reason): bool
    {
        $reason = strtolower($reason);

        foreach (['550', '551', '553', 'no such user', 'user unknown', 'mailbox unavailable', 'does not exist', 'recipient rejected'] as $needle) {
            if (str_contains($reason, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function countSentLastHour(): int
    {
        $row = Db::fetch(Db::query(
            "SELECT COUNT(*) AS cnt FROM {prefix}newsletter_queue_items
             WHERE status = 'sent' AND sent_at IS NOT NULL AND sent_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)"
        ));

        return (int) ($row['cnt'] ?? 0);
    }

    private function countTable(string $table): int
    {
        $row = Db::fetch(Db::query('SELECT COUNT(*) AS cnt FROM {prefix}' . $table));
        return (int) ($row['cnt'] ?? 0);
    }

    private function countByStatus(string $table, string $status): int
    {
        $row = Db::fetch(Db::query('SELECT COUNT(*) AS cnt FROM {prefix}' . $table . ' WHERE status = ?', [$status]));
        return (int) ($row['cnt'] ?? 0);
    }

    public function validateAction(): bool
    {
        $this->errors = [];
        return $this->validatePost($_POST);
    }

    private function validatePost(array $data): bool
    {
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
            $this->errors[] = 'Nieprawidlowy typ zadania.';
            return false;
        }

        if (!keyform::validateKey($data)) {
            $this->errors[] = 'Nieprawidlowy token bezpieczenstwa.';
            return false;
        }

        return true;
    }

    private function defaultSubscriber(): array
    {
        return [
            'id' => 0,
            'email' => '',
            'first_name' => '',
            'last_name' => '',
            'status' => 'active',
            'source' => 'admin',
            'notes' => '',
            'consent_granted' => 1,
            'consent_label' => 'Wyrazam zgode na przetwarzanie danych w celu otrzymywania newslettera.',
            'consent_text' => '',
        ];
    }

    private function defaultGroup(): array
    {
        return [
            'id' => 0,
            'name' => '',
            'slug' => '',
            'description' => '',
            'status' => 1,
        ];
    }

    private function defaultTemplate(): array
    {
        return [
            'id' => 0,
            'name' => '',
            'subject' => '',
            'body_html' => '',
            'body_text' => '',
            'is_default' => 0,
            'status' => 'active',
        ];
    }

    private function defaultCampaign(): array
    {
        return [
            'id' => 0,
            'name' => '',
            'template_id' => 0,
            'target_type' => 'manual',
            'target_filter' => '',
            'subject_override' => '',
            'body_html_override' => '',
            'body_text_override' => '',
            'status' => 'draft',
            'scheduled_at' => '',
        ];
    }

    private function buildSubscriberPayload(array $data, bool $includeNames): array
    {
        $consentGranted = !empty($data['consent_granted']) ? 1 : 0;
        $legalBasis = ContactCsv::normalizeLegalBasis((string) ($data['legal_basis'] ?? ''));

        // Przy uzasadnionym interesie nie ma zgody ani jej IP — adresy pozyskuje sie
        // ogolnodostepne adresy B2B. Zapisywanie wtedy "daty zgody" i IP
        // operatora panelu byloby falszywym sladem w dokumentacji RODO;
        // zostaje data i zrodlo pozyskania.
        $isConsent = $legalBasis === 'consent';

        $payload = [
            'status' => $this->normalizeStatus((string) ($data['status'] ?? 'active')),
            'source' => 'admin',
            'notes' => $this->normalizeNullable($data['notes'] ?? ''),
            'consent_granted' => $consentGranted,
            'consent_label' => $this->normalizeNullable($data['consent_label'] ?? ''),
            'consent_text' => $this->normalizeNullable($data['consent_text'] ?? ''),
            'consent_ip' => ($consentGranted && $isConsent) ? $this->resolveRemoteIp() : null,
            'consent_at' => $consentGranted ? date('Y-m-d H:i:s') : null,
            // RODO: dla kontaktow B2B (partnerzy, media) podstawa bywa
            // uzasadniony interes, nie zgoda — to musi byc zapisane wprost.
            'legal_basis' => $legalBasis,
            'consent_source' => $this->normalizeNullable($data['consent_source'] ?? ''),
            'company' => $this->normalizeNullable($data['company'] ?? ''),
            'outlet' => $this->normalizeNullable($data['outlet'] ?? ''),
            'role' => $this->normalizeNullable($data['role'] ?? ''),
            'phone' => $this->normalizeNullable($data['phone'] ?? ''),
        ];

        $custom = $this->parseCustomFields((string) ($data['custom_fields'] ?? ''));
        $payload['custom_fields'] = $custom === [] ? null : json_encode($custom, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($includeNames) {
            $payload['first_name'] = $this->normalizeNullable($data['first_name'] ?? '');
            $payload['last_name'] = $this->normalizeNullable($data['last_name'] ?? '');
        }

        return $payload;
    }

    /**
     * Pola wlasne wpisywane w panelu jako "klucz = wartosc" w kolejnych liniach.
     *
     * @return array<string, string>
     */
    private function parseCustomFields(string $input): array
    {
        $input = trim($input);
        if ($input === '') {
            return [];
        }

        // Dopuszczamy tez wklejenie gotowego JSON-a.
        if (str_starts_with($input, '{')) {
            return Personalizer::decodeCustom($input);
        }

        $fields = [];
        foreach (preg_split('~\r\n|\r|\n~', $input) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || !str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $key = strtolower(trim($key));
            $key = preg_replace('~[^a-z0-9_]+~', '_', $key) ?? '';
            $key = trim($key, '_');
            $value = trim($value);

            if ($key !== '' && $value !== '') {
                $fields[$key] = $value;
            }
        }

        return $fields;
    }

    /**
     * Pola wlasne w formie edytowalnej w panelu (klucz = wartosc na linie).
     */
    public function formatCustomFields(mixed $raw): string
    {
        $fields = Personalizer::decodeCustom($raw);
        if ($fields === []) {
            return '';
        }

        $lines = [];
        foreach ($fields as $key => $value) {
            $lines[] = $key . ' = ' . $value;
        }

        return implode("\n", $lines);
    }

    private function buildTargetFilterFromPost(string $targetType, array $data): ?array
    {
        $filter = [
            'group_ids' => [],
            'subscriber_ids' => [],
            'manual_emails' => trim((string) ($data['manual_emails'] ?? '')),
        ];

        if ($targetType === 'group') {
            $filter['group_ids'] = $this->normalizeGroupIds($data['group_ids'] ?? []);
            if ($filter['group_ids'] === []) {
                $this->errors[] = 'Dla targetu grupowego wybierz co najmniej jedna grupe.';
                return null;
            }
        }

        if ($targetType === 'subscriber') {
            $filter['subscriber_ids'] = $this->normalizeIntIds($data['subscriber_ids'] ?? []);
            if ($filter['subscriber_ids'] === []) {
                $this->errors[] = 'Dla targetu subskrybent wybierz co najmniej jeden adres z bazy.';
                return null;
            }
        }

        if ($targetType === 'manual') {
            [$emails] = $this->parseEmails((string) $filter['manual_emails']);
            if ($emails === []) {
                $this->errors[] = 'Dla targetu recznego podaj co najmniej jeden poprawny adres e-mail.';
                return null;
            }
        }

        return $filter;
    }

    private function normalizeStatus(string $status): string
    {
        $allowed = ['active', 'pending', 'unsubscribed', 'bounced'];
        return in_array($status, $allowed, true) ? $status : 'active';
    }

    private function normalizeTemplateStatus(string $status): string
    {
        $allowed = ['draft', 'active', 'archived'];
        return in_array($status, $allowed, true) ? $status : 'active';
    }

    private function normalizeCampaignStatus(string $status): string
    {
        $allowed = ['draft', 'queued', 'sending', 'sent', 'cancelled'];
        return in_array($status, $allowed, true) ? $status : 'draft';
    }

    private function normalizeTargetType(string $targetType): string
    {
        $allowed = ['subscriber', 'group', 'all', 'manual'];
        return in_array($targetType, $allowed, true) ? $targetType : 'manual';
    }

    private function normalizeGroupIds(mixed $input): array
    {
        return $this->normalizeIntIds($input);
    }

    private function normalizeIntIds(mixed $input): array
    {
        if (!is_array($input)) {
            return [];
        }

        $ids = [];
        foreach ($input as $value) {
            $id = (int) $value;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }

    private function parseEmails(string $input): array
    {
        $tokens = preg_split('/[\s,;]+/', strtolower(trim($input))) ?: [];
        $valid = [];
        $invalid = [];

        foreach ($tokens as $token) {
            $email = trim($token);
            if ($email === '') {
                continue;
            }

            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $valid[$email] = $email;
            } else {
                $invalid[$email] = $email;
            }
        }

        return [array_values($valid), array_values($invalid)];
    }

    private function decodeTargetFilter(string $encoded): array
    {
        if ($encoded === '') {
            return ['group_ids' => [], 'subscriber_ids' => [], 'manual_emails' => ''];
        }

        $decoded = json_decode($encoded, true);
        if (!is_array($decoded)) {
            return ['group_ids' => [], 'subscriber_ids' => [], 'manual_emails' => ''];
        }

        return [
            'group_ids' => $this->normalizeGroupIds($decoded['group_ids'] ?? []),
            'subscriber_ids' => $this->normalizeIntIds($decoded['subscriber_ids'] ?? []),
            'manual_emails' => trim((string) ($decoded['manual_emails'] ?? '')),
        ];
    }

    private function findSubscriberByEmail(string $email): ?array
    {
        $row = Db::fetch(Db::select('newsletter_subscribers', ['email' => $email], '*', null, '1'));
        return $row === false ? null : $row;
    }

    private function attachSubscriberGroups(int $subscriberId, array $groupIds): void
    {
        foreach ($groupIds as $groupId) {
            $exists = Db::fetch(Db::select('newsletter_group_subscribers', [
                'subscriber_id' => $subscriberId,
                'group_id' => $groupId,
            ], 'id', null, '1'));

            if ($exists === false) {
                Db::insert('newsletter_group_subscribers', [
                    'subscriber_id' => $subscriberId,
                    'group_id' => $groupId,
                ]);
            }
        }
    }

    private function syncSubscriberGroups(int $subscriberId, array $groupIds): void
    {
        $existing = $this->getSubscriberGroupIds($subscriberId);

        foreach (array_diff($existing, $groupIds) as $groupId) {
            Db::delete('newsletter_group_subscribers', [
                'subscriber_id' => $subscriberId,
                'group_id' => (int) $groupId,
            ]);
        }

        $this->attachSubscriberGroups($subscriberId, $groupIds);
    }

    private function generateUniqueGroupSlug(string $slug, int $ignoreId = 0): string
    {
        $baseSlug = $slug !== '' ? $slug : 'newsletter-group';
        $candidate = $baseSlug;
        $suffix = 2;

        while (true) {
            $existing = Db::fetch(Db::select('newsletter_groups', ['slug' => $candidate], 'id', null, '1'));
            if ($existing === false || (int) ($existing['id'] ?? 0) === $ignoreId) {
                return $candidate;
            }

            $candidate = $baseSlug . '-' . $suffix;
            $suffix++;
        }
    }

    private function resolveCampaignRecipients(array $campaign): array
    {
        $targetType = $this->normalizeTargetType((string) ($campaign['target_type'] ?? 'manual'));
        $filter = $this->decodeTargetFilter((string) ($campaign['target_filter'] ?? ''));

        if ($targetType === 'all') {
            $rows = Db::fetchAll(Db::select('newsletter_subscribers', ['status' => 'active'], 'id AS subscriber_id, email, first_name, last_name', 'email ASC'));
            return $this->deduplicateRecipients($rows);
        }

        if ($targetType === 'group') {
            $groupIds = $filter['group_ids'];
            if ($groupIds === []) {
                return [];
            }

            [$placeholders, $params] = $this->buildInClause($groupIds);
            $sql = "
                SELECT DISTINCT s.id AS subscriber_id, s.email, s.first_name, s.last_name
                FROM {prefix}newsletter_subscribers s
                INNER JOIN {prefix}newsletter_group_subscribers gs ON gs.subscriber_id = s.id
                INNER JOIN {prefix}newsletter_groups g ON g.id = gs.group_id
                WHERE s.status = 'active'
                  AND g.status = 1
                  AND gs.group_id IN ({$placeholders})
                ORDER BY s.email ASC
            ";

            return $this->deduplicateRecipients(Db::fetchAll(Db::query($sql, $params)));
        }

        if ($targetType === 'subscriber') {
            $subscriberIds = $filter['subscriber_ids'];
            if ($subscriberIds === []) {
                return [];
            }

            [$placeholders, $params] = $this->buildInClause($subscriberIds);
            $sql = 'SELECT id AS subscriber_id, email, first_name, last_name FROM {prefix}newsletter_subscribers WHERE status = \'active\' AND id IN (' . $placeholders . ') ORDER BY email ASC';
            return $this->deduplicateRecipients(Db::fetchAll(Db::query($sql, $params)));
        }

        [$emails] = $this->parseEmails((string) ($filter['manual_emails'] ?? ''));
        $rows = [];
        foreach ($emails as $email) {
            $contact = $this->findSubscriberByEmail($email);
            if ($contact && ($contact['status'] ?? '') !== 'active') {
                continue;
            }
            $rows[] = ['subscriber_id' => $contact['id'] ?? null, 'email' => $email];
        }

        return $this->deduplicateRecipients($rows);
    }

    private function deduplicateRecipients(array $rows): array
    {
        $deduplicated = [];
        foreach ($rows as $row) {
            $email = strtolower(trim((string) ($row['email'] ?? '')));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $deduplicated[$email] = [
                'subscriber_id' => isset($row['subscriber_id']) ? (int) $row['subscriber_id'] : null,
                'email' => $email,
                'first_name' => $row['first_name'] ?? null,
                'last_name' => $row['last_name'] ?? null,
            ];
        }

        return array_values($deduplicated);
    }

    /**
     * Składa gotowa wiadomosc dla jednej pozycji kolejki (lub testu).
     *
     * Odpowiada za: personalizacje, wymuszenie linku wypisu w tresci,
     * naglowki List-Unsubscribe, wersje tekstowa i zalaczniki.
     */
    private function buildQueueMailData(array $item): ?array
    {
        $this->lastBuildError = null;

        $sender = $this->resolveSenderAddress();
        if ($sender === null) {
            $this->lastBuildError = 'Brak adresu nadawcy. Uzupelnij Ustawienia -> Poczta SMTP (pole nadawcy) lub e-mail kontaktowy strony.';
            return null;
        }

        $subjectTemplate = trim((string) ($item['subject_override'] ?: $item['template_subject'] ?: ''));
        $bodyHtmlTemplate = trim((string) ($item['body_html_override'] ?: $item['template_body_html'] ?: ''));
        $bodyTextTemplate = trim((string) ($item['body_text_override'] ?: $item['template_body_text'] ?: ''));

        if ($subjectTemplate === '') {
            $subjectTemplate = 'Newsletter';
        }

        if ($bodyHtmlTemplate === '' && $bodyTextTemplate !== '') {
            $bodyHtmlTemplate = nl2br(htmlspecialchars($bodyTextTemplate, ENT_QUOTES, 'UTF-8'));
        }

        if ($bodyHtmlTemplate === '') {
            $this->lastBuildError = 'Kampania nie ma tresci — wybierz szablon albo wpisz HTML override.';
            return null;
        }

        $settings = $this->getSettings();
        $site = $this->buildSiteContext($item);
        if (!empty($item['subscriber_id']) && $site['unsubscribe_token_present'] === '') {
            $this->lastBuildError = 'Brak adresu strony lub tokenu wypisu. Sprawdź konfigurację newslettera.';
            return null;
        }
        $context = Personalizer::contextFromRow($item, $site);

        $subject = Personalizer::render($subjectTemplate, $context);
        $bodyHtml = Personalizer::render($bodyHtmlTemplate, $context, true);
        $unsubscribeUrl = (string) ($context['unsubscribe_url'] ?? '');

        $footerText = trim((string) ($item['campaign_footer_text'] ?? '')) !== ''
            ? (string) $item['campaign_footer_text']
            : (string) $settings['footer_text'];

        $bodyHtml = MailDecorator::ensureUnsubscribeHtml(
            $bodyHtml,
            $unsubscribeUrl,
            Personalizer::render($footerText, $context),
            (string) $settings['privacy_url']
        );

        $bodyText = $bodyTextTemplate !== ''
            ? Personalizer::render($bodyTextTemplate, $context)
            : MailDecorator::htmlToText($bodyHtml);
        $bodyText = MailDecorator::ensureUnsubscribeText($bodyText, $unsubscribeUrl);

        $fromName = trim((string) ($item['campaign_from_name'] ?? ''));
        if ($fromName === '') {
            $fromName = trim((string) $settings['from_name']);
        }
        if ($fromName === '') {
            $fromName = (string) (Wind::getInfo('site_name') ?: Wind::getInfo('meta_title') ?: 'Newsletter');
        }

        $replyTo = trim((string) ($item['campaign_reply_to'] ?? ''));
        if ($replyTo === '' || !filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $replyTo = trim((string) $settings['reply_to']);
        }
        if ($replyTo === '' || !filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $replyTo = $sender;
        }

        return [
            'nadawca' => $sender,
            'odbiorca' => (string) $item['email'],
            'tytul' => $subject,
            'tresc' => $bodyHtml,
            'body_text' => $bodyText,
            'from_name' => $fromName,
            'reply_to' => $replyTo,
            // Tresc newslettera ma wlasny layout — bez owijania w systemowy
            // szablon z duplikatem tematu w naglowku H1.
            'skip_template' => true,
            // Naglowek List-Unsubscribe (zwlaszcza One-Click) ma sens tylko,
            // gdy link faktycznie wypisuje konkretny adres. Dla adresow bez
            // tokenu zostaje sam link w stopce plus adres mailowy do wypisu.
            'headers' => MailDecorator::bulkHeaders(
                ($site['unsubscribe_token_present'] ?? '') !== '' ? $unsubscribeUrl : '',
                (string) $settings['unsubscribe_mailto'],
                (string) ($item['campaign_id'] ?? '')
            ),
            'attachments' => $this->resolveAttachments((string) ($item['campaign_attachments'] ?? '')),
        ];
    }

    /**
     * Adresy publiczne w kontekscie personalizacji (wypis, potwierdzenie).
     *
     * @return array<string, string>
     */
    private function buildSiteContext(array $item): array
    {
        global $sky;

        $siteUrl = rtrim(trim((string) ($sky['sky']['base_url'] ?? '')), '/');
        $actionBaseUrl = $this->resolveNewsletterPublicUrl();
        $unsubscribeToken = $this->ensureUnsubscribeTokenForItem($item);

        if ($actionBaseUrl !== null && $unsubscribeToken !== '') {
            // Normalna sciezka: link jednoklikowy, wiazany z konkretnym kontaktem.
            $unsubscribeUrl = $actionBaseUrl . '?newsletter_unsubscribe_token=' . rawurlencode($unsubscribeToken);
            $tokenPresent = true;
        } else {
            // Adres recznie wpisany albo wysylka testowa: tokenu nie ma, ale
            // mail i tak musi prowadzic do strony, gdzie da sie zarzadzic zgoda.
            $unsubscribeUrl = $actionBaseUrl ?? '';
            $tokenPresent = false;
        }

        return [
            'site_name' => (string) (Wind::getInfo('site_name') ?: Wind::getInfo('meta_title') ?: ($_SERVER['HTTP_HOST'] ?? '')),
            'site_url' => $siteUrl,
            'unsubscribe_url' => $unsubscribeUrl,
            'unsubscribe_token_present' => $tokenPresent ? '1' : '',
            'confirm_url' => '',
            'preferences_url' => (string) $this->getSettings()['privacy_url'],
        ];
    }

    /**
     * Zalaczniki kampanii — sciezki wzgledne wobec katalogu media/ lub files/.
     * Poza te katalogi nie wychodzimy, zeby nie dolaczyc pliku z konfiguracja.
     *
     * @return list<array{path: string, name: string}>
     */
    private function resolveAttachments(string $raw): array
    {
        $raw = trim($raw);
        if ($raw === '') {
            return [];
        }

        $root = rtrim(str_replace('\\', '/', (string) (defined('ROOT_DIR') ? ROOT_DIR : dirname(__DIR__, 4))), '/');
        $allowedRoots = [$root . '/media', $root . '/files'];

        $attachments = [];
        foreach (preg_split('~\r\n|\r|\n|,~', $raw) ?: [] as $entry) {
            $entry = trim($entry);
            if ($entry === '') {
                continue;
            }

            $entry = ltrim(str_replace(['\\', '../'], ['/', ''], $entry), '/');
            $candidate = $root . '/' . $entry;
            $real = realpath($candidate);

            if ($real === false || !is_file($real)) {
                logger::addEvent(2, __FILE__, __LINE__, 'Zalacznik newslettera nie istnieje: ' . $entry);
                continue;
            }

            $real = str_replace('\\', '/', $real);
            $inAllowedRoot = false;
            foreach ($allowedRoots as $allowed) {
                if (str_starts_with($real, $allowed . '/')) {
                    $inAllowedRoot = true;
                    break;
                }
            }

            if (!$inAllowedRoot) {
                logger::addEvent(2, __FILE__, __LINE__, 'Zalacznik newslettera poza dozwolonym katalogiem: ' . $entry);
                continue;
            }

            $attachments[] = ['path' => $real, 'name' => basename($real)];
        }

        return $attachments;
    }

    private function ensureUnsubscribeTokenForItem(array $item): string
    {
        $token = trim((string) ($item['unsubscribe_token'] ?? ''));
        if ($token !== '') {
            return $token;
        }

        $subscriberId = (int) ($item['subscriber_id'] ?? 0);
        if ($subscriberId <= 0) {
            return '';
        }

        // Dwie równoległe kampanie muszą dostać ten sam, trwały token wypisu.
        if (!Db::query(
            "UPDATE {prefix}newsletter_subscribers SET unsubscribe_token = ?
             WHERE id = ? AND (unsubscribe_token IS NULL OR unsubscribe_token = '')",
            [$this->generateToken(), $subscriberId]
        )) {
            return '';
        }
        $row = Db::fetch(Db::select('newsletter_subscribers', ['id' => $subscriberId], 'unsubscribe_token'));
        return (string) ($row['unsubscribe_token'] ?? '');
    }

    private function resolveNewsletterPublicUrl(): ?string
    {
        return NewsletterSchema::publicUrl();
    }

    private function generateToken(): string
    {
        try {
            return bin2hex(random_bytes(32));
        } catch (Exception $e) {
            return sha1(uniqid('newsletter', true) . microtime(true));
        }
    }

    private function resolveSenderAddress(): ?string
    {
        $candidates = [
            Wind::getInfo('smtp_mail'),
            Wind::getInfo('smtp_from'),
            Wind::getInfo('site_email'),
            Wind::getInfo('nemail'),
        ];

        foreach ($candidates as $candidate) {
            $email = trim((string) $candidate);
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return $email;
            }
        }

        return null;
    }

    private function markQueueFailed(int $queueId, string $message): void
    {
        Db::update('newsletter_queue_items', [
            'status' => 'failed',
            'last_error' => $message,
        ], ['id' => $queueId]);
    }

    private function buildInClause(array $values): array
    {
        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        return [$placeholders, array_values($values)];
    }

    private function normalizeDateTime(mixed $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $timestamp = strtotime($value);
        return $timestamp === false ? null : date('Y-m-d H:i:s', $timestamp);
    }

    private function slugify(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
            if (is_string($converted) && $converted !== '') {
                $value = $converted;
            }
        }

        $value = strtolower($value);
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
        return trim($value, '-');
    }

    private function normalizeNullable(mixed $value): ?string
    {
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }

    private function resolveRemoteIp(): ?string
    {
        $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        return $ip === '' ? null : $ip;
    }

    // ---------------------------------------------------------------------
    // Ustawienia modulu (limity wysylki, stopka, nadawca)
    // ---------------------------------------------------------------------

    /**
     * @return array<string, string|int>
     */
    public function getSettings(): array
    {
        if ($this->settingsCache !== null) {
            return $this->settingsCache;
        }

        $settings = self::DEFAULT_SETTINGS;

        try {
            $rows = Db::fetchAll(Db::select('newsletter_settings', null, 'name, value'));
            foreach ($rows as $row) {
                $name = (string) ($row['name'] ?? '');
                if ($name !== '' && array_key_exists($name, $settings)) {
                    $settings[$name] = (string) ($row['value'] ?? '');
                }
            }
        } catch (Exception $e) {
            logger::addEvent(2, __FILE__, __LINE__, 'Blad odczytu ustawien newslettera: ' . $e->getMessage());
        }

        $settings['per_run'] = max(1, min(SendThrottle::MAX_PER_RUN, (int) $settings['per_run']));
        $settings['per_hour'] = max(0, (int) $settings['per_hour']);
        $settings['max_attempts'] = max(1, min(10, (int) $settings['max_attempts']));

        $this->settingsCache = $settings;

        return $settings;
    }

    public function getForms(): array
    {
        return Db::fetchAll(Db::select('newsletter_forms', null, '*', 'id ASC'));
    }

    public function saveSettings(): bool
    {
        $this->errors = [];
        if (!$this->validatePost($_POST)) {
            return false;
        }

        $mailto = trim((string) ($_POST['unsubscribe_mailto'] ?? ''));
        if ($mailto !== '' && !filter_var($mailto, FILTER_VALIDATE_EMAIL)) {
            $this->errors[] = 'Adres do wypisu (mailto) jest niepoprawny.';
            return false;
        }

        $replyTo = trim((string) ($_POST['reply_to'] ?? ''));
        if ($replyTo !== '' && !filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $this->errors[] = 'Adres Reply-To jest niepoprawny.';
            return false;
        }

        $privacy = trim((string) ($_POST['privacy_url'] ?? ''));
        if ($privacy !== '' && !preg_match('~^/(?![/\\\\])~', $privacy)
            && !(str_starts_with($privacy, 'https://') && filter_var($privacy, FILTER_VALIDATE_URL))) {
            $this->errors[] = 'Podaj adres HTTPS lub ścieżkę zaczynającą się od /.';
            return false;
        }
        $color = (string) ($_POST['accent_color'] ?? '#166075');
        if (!preg_match('/^#[a-f0-9]{6}$/iD', $color)) {
            $this->errors[] = 'Niepoprawny kolor przycisku.';
            return false;
        }
        $formId = (int) ($_POST['form_id'] ?? 0);
        $fields = [];
        if ($formId > 0) {
            $form = Db::fetch(Db::select('newsletter_forms', ['id' => $formId]));
            $groups = $this->normalizeGroupIds($_POST['form_groups'] ?? []);
            $active = array_column($this->getActiveGroups(), 'id');
            if (!$form || array_diff($groups, $active)) {
                $this->errors[] = 'Sprawdź formularz i wybrane grupy.';
                return false;
            }
            $saved = preg_split('/\D+/', (string) ($form['group_ids'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
            $fields['group_ids'] = implode(',', array_merge($groups, array_diff($saved ?: [], $active)));
            foreach (['title', 'description', 'consent_label', 'submit_label', 'success_message', 'error_message'] as $key) {
                $fields[$key] = trim((string) ($_POST['form_' . $key] ?? ''));
            }
            if ($fields['consent_label'] === '' || $fields['submit_label'] === '' || strlen($fields['group_ids']) > 190) {
                $this->errors[] = 'Uzupełnij zgodę i etykietę przycisku lub zmniejsz liczbę grup.';
                return false;
            }
        }

        $values = [
            'per_run' => (string) max(1, min(SendThrottle::MAX_PER_RUN, (int) ($_POST['per_run'] ?? SendThrottle::DEFAULT_PER_RUN))),
            'per_hour' => (string) max(0, (int) ($_POST['per_hour'] ?? SendThrottle::DEFAULT_PER_HOUR)),
            'max_attempts' => (string) max(1, min(10, (int) ($_POST['max_attempts'] ?? 3))),
            'from_name' => trim((string) ($_POST['from_name'] ?? '')),
            'reply_to' => $replyTo,
            'footer_text' => trim((string) ($_POST['footer_text'] ?? '')),
            'unsubscribe_mailto' => $mailto,
            'privacy_url' => $privacy,
            'accent_color' => $color,
            'confirm_label' => trim((string) ($_POST['confirm_label'] ?? '')),
            'confirm_subject' => trim((string) ($_POST['confirm_subject'] ?? '')),
        ];

        if (!Db::transaction(static function () use ($values, $fields, $formId): bool {
            foreach ($values as $name => $value) {
                if (!Db::query(
                    'INSERT INTO {prefix}newsletter_settings (name, value) VALUES (?, ?)
                     ON DUPLICATE KEY UPDATE value = ?',
                    [$name, $value, $value]
                )) {
                    return false;
                }
            }
            return !$fields || Db::update('newsletter_forms', $fields, ['id' => $formId]) !== false;
        })) {
            $this->errors[] = 'Nie zapisano konfiguracji newslettera.';
            return false;
        }

        $this->settingsCache = null;
        tipi::setMsg('Ustawienia mailingu zostały zapisane.', Tipi::MSG_SUCCESS);

        return true;
    }

    // ---------------------------------------------------------------------
    // Log wysylki i raport kampanii
    // ---------------------------------------------------------------------

    private function log(?int $campaignId, ?int $subscriberId, ?string $email, string $event, ?string $message): void
    {
        try {
            Db::insert('newsletter_logs', [
                'campaign_id' => ($campaignId !== null && $campaignId > 0) ? $campaignId : null,
                'subscriber_id' => ($subscriberId !== null && $subscriberId > 0) ? $subscriberId : null,
                'email' => $email !== null && $email !== '' ? $email : null,
                'event' => $event,
                'message' => $message !== null && $message !== '' ? mb_substr($message, 0, 2000) : null,
            ]);
        } catch (Exception $e) {
            logger::addEvent(2, __FILE__, __LINE__, 'Blad zapisu logu newslettera: ' . $e->getMessage());
        }
    }

    /**
     * @param array{campaign_id?: int, event?: string, limit?: int} $filters
     */
    public function getLogs(array $filters = []): array
    {
        $conditions = [];
        $params = [];

        $campaignId = (int) ($filters['campaign_id'] ?? 0);
        if ($campaignId > 0) {
            $conditions[] = 'l.campaign_id = ?';
            $params[] = $campaignId;
        }

        $event = trim((string) ($filters['event'] ?? ''));
        if ($event === 'errors') {
            $conditions[] = "l.event IN ('failed','bounced')";
        } elseif ($event !== '') {
            $conditions[] = 'l.event = ?';
            $params[] = $event;
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $limit = max(1, min(500, (int) ($filters['limit'] ?? 100)));

        $sql = "
            SELECT l.*, c.name AS campaign_name
            FROM {prefix}newsletter_logs l
            LEFT JOIN {prefix}newsletter_campaigns c ON c.id = l.campaign_id
            {$where}
            ORDER BY l.created_at DESC, l.id DESC
            LIMIT {$limit}
        ";

        try {
            return Db::fetchAll(Db::query($sql, $params));
        } catch (Exception $e) {
            logger::addEvent(2, __FILE__, __LINE__, 'Blad odczytu logow newslettera: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Raport kampanii: liczniki kolejki, odbicia i lista bledow.
     *
     * @return array<string, mixed>|null
     */
    public function getCampaignReport(int $campaignId): ?array
    {
        $campaign = $this->getCampaignWithTemplate($campaignId);
        if ($campaign === null) {
            return null;
        }

        $counts = Db::fetch(Db::query(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) AS processing,
                SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) AS sent,
                SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) AS failed,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled,
                MIN(sent_at) AS first_sent_at,
                MAX(sent_at) AS last_sent_at
             FROM {prefix}newsletter_queue_items
             WHERE campaign_id = ?",
            [$campaignId]
        ));

        $bounced = Db::fetch(Db::query(
            "SELECT COUNT(*) AS cnt FROM {prefix}newsletter_logs WHERE campaign_id = ? AND event = 'bounced'",
            [$campaignId]
        ));

        $errorGroups = Db::fetchAll(Db::query(
            "SELECT last_error, COUNT(*) AS cnt
             FROM {prefix}newsletter_queue_items
             WHERE campaign_id = ? AND status = 'failed' AND last_error IS NOT NULL
             GROUP BY last_error
             ORDER BY cnt DESC
             LIMIT 20",
            [$campaignId]
        ));

        $items = Db::fetchAll(Db::query(
            "SELECT q.*, s.first_name, s.last_name, s.company, s.outlet
             FROM {prefix}newsletter_queue_items q
             LEFT JOIN {prefix}newsletter_subscribers s ON s.id = q.subscriber_id
             WHERE q.campaign_id = ?
             ORDER BY FIELD(q.status, 'failed','pending','processing','cancelled','sent'), q.id ASC
             LIMIT 500",
            [$campaignId]
        ));

        $settings = $this->getSettings();
        $pending = (int) ($counts['pending'] ?? 0);

        return [
            'campaign' => $campaign,
            'counts' => [
                'total' => (int) ($counts['total'] ?? 0),
                'pending' => $pending,
                'processing' => (int) ($counts['processing'] ?? 0),
                'sent' => (int) ($counts['sent'] ?? 0),
                'failed' => (int) ($counts['failed'] ?? 0),
                'cancelled' => (int) ($counts['cancelled'] ?? 0),
                'bounced' => (int) ($bounced['cnt'] ?? 0),
            ],
            'first_sent_at' => $counts['first_sent_at'] ?? null,
            'last_sent_at' => $counts['last_sent_at'] ?? null,
            'estimate' => SendThrottle::estimate($pending, (int) $settings['per_run'], (int) $settings['per_hour']),
            'error_groups' => $errorGroups,
            'items' => $items,
            'logs' => $this->getLogs(['campaign_id' => $campaignId, 'limit' => 200]),
            'target' => $this->describeCampaignTarget($campaign),
        ];
    }

    // ---------------------------------------------------------------------
    // Import i eksport kontaktow
    // ---------------------------------------------------------------------

    /**
     * Import listy kontaktow z CSV.
     *
     * @return array{imported: int, updated: int, skipped: int, errors: list<string>}|null
     */
    public function importContacts(): ?array
    {
        $this->errors = [];
        if (!$this->validatePost($_POST)) {
            return null;
        }

        $csv = '';
        $upload = $_FILES['csv_file'] ?? null;

        if (is_array($upload) && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $tmpName = (string) ($upload['tmp_name'] ?? '');
            if ($tmpName === '' || !is_uploaded_file($tmpName)) {
                $this->errors[] = 'Nie udalo sie odczytac wgranego pliku.';
                return null;
            }

            if ((int) ($upload['size'] ?? 0) > 4 * 1024 * 1024) {
                $this->errors[] = 'Plik CSV jest wiekszy niz 4 MB — podziel import na czesci.';
                return null;
            }

            $csv = (string) file_get_contents($tmpName);
        } else {
            $csv = (string) ($_POST['csv_text'] ?? '');
        }

        if (trim($csv) === '') {
            $this->errors[] = 'Wgraj plik CSV albo wklej dane w pole tekstowe.';
            return null;
        }

        if (!mb_check_encoding($csv, 'UTF-8')) {
            // Excel na Windows zapisuje czesto w CP1250.
            $converted = function_exists('iconv') ? @iconv('Windows-1250', 'UTF-8', $csv) : false;
            if (is_string($converted)) {
                $csv = $converted;
            }
        }

        $parsed = ContactCsv::parse($csv);
        if ($parsed['rows'] === []) {
            $this->errors = $parsed['errors'] !== [] ? $parsed['errors'] : ['Plik nie zawiera danych do importu.'];
            return null;
        }

        $defaultGroupIds = $this->normalizeGroupIds($_POST['group_ids'] ?? []);
        $defaultBasis = ContactCsv::normalizeLegalBasis((string) ($_POST['legal_basis'] ?? ''));
        $defaultSource = trim((string) ($_POST['consent_source'] ?? ''));
        $createGroups = !empty($_POST['create_groups']);
        $overwriteNames = !empty($_POST['overwrite']);

        $result = ['imported' => 0, 'updated' => 0, 'skipped' => (int) $parsed['skipped'], 'errors' => $parsed['errors']];

        foreach ($parsed['rows'] as $row) {
            $email = (string) $row['email'];
            $groupIds = $defaultGroupIds;

            foreach ((array) $row['groups'] as $groupName) {
                $groupId = $this->resolveGroupIdByName((string) $groupName, $createGroups);
                if ($groupId > 0 && !in_array($groupId, $groupIds, true)) {
                    $groupIds[] = $groupId;
                }
            }

            $custom = [];
            if (trim((string) $row['role']) !== '') {
                $custom['stanowisko'] = (string) $row['role'];
            }

            $payload = [
                'email' => $email,
                'status' => (string) $row['status'],
                'source' => 'import',
                'company' => $this->normalizeNullable($row['company']),
                'outlet' => $this->normalizeNullable($row['outlet']),
                'role' => $this->normalizeNullable($row['role']),
                'phone' => $this->normalizeNullable($row['phone']),
                'notes' => $this->normalizeNullable($row['notes']),
                'legal_basis' => $row['legal_basis'] !== 'consent' ? (string) $row['legal_basis'] : $defaultBasis,
                'consent_source' => $this->normalizeNullable($row['consent_source'] !== '' ? $row['consent_source'] : $defaultSource),
                'consent_granted' => 1,
                'consent_at' => $row['consent_at'] ?? date('Y-m-d H:i:s'),
                'custom_fields' => $custom === [] ? null : json_encode($custom, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ];

            $existing = $this->findSubscriberByEmail($email);

            if ($existing !== null) {
                $subscriberId = (int) $existing['id'];

                // Kontakt, ktory sam sie wypisal, nie wraca przez import.
                if (($existing['status'] ?? '') === 'unsubscribed') {
                    $result['skipped']++;
                    $result['errors'][] = 'Wiersz ' . $row['line'] . ': ' . $email . ' jest wypisany — pominieto (wymagana nowa zgoda).';
                    continue;
                }

                if (!$overwriteNames) {
                    unset($payload['status'], $payload['notes']);
                    foreach (['company', 'outlet', 'role', 'phone'] as $field) {
                        if (trim((string) ($existing[$field] ?? '')) !== '') {
                            unset($payload[$field]);
                        }
                    }
                }

                if ($overwriteNames || trim((string) ($existing['first_name'] ?? '')) === '') {
                    $payload['first_name'] = $this->normalizeNullable($row['first_name']);
                }
                if ($overwriteNames || trim((string) ($existing['last_name'] ?? '')) === '') {
                    $payload['last_name'] = $this->normalizeNullable($row['last_name']);
                }

                unset($payload['email'], $payload['consent_granted'], $payload['consent_at']);
                if (in_array($existing['status'] ?? '', ['pending', 'bounced'], true)) {
                    unset($payload['status']);
                }
                Db::update('newsletter_subscribers', $payload, ['id' => $subscriberId]);
                $this->attachSubscriberGroups($subscriberId, $groupIds);
                $result['updated']++;
                continue;
            }

            $payload['first_name'] = $this->normalizeNullable($row['first_name']);
            $payload['last_name'] = $this->normalizeNullable($row['last_name']);
            $payload['unsubscribe_token'] = $this->generateToken();

            $inserted = Db::insert('newsletter_subscribers', $payload);
            $subscriberId = $inserted ? (int) Db::lastInsertId() : 0;

            if ($subscriberId > 0) {
                $this->attachSubscriberGroups($subscriberId, $groupIds);
                $result['imported']++;
            } else {
                $result['skipped']++;
                $result['errors'][] = 'Wiersz ' . $row['line'] . ': nie udalo sie zapisac ' . $email . '.';
            }
        }

        tipi::setMsg(
            'Import zakonczony: dodano ' . $result['imported'] . ', zaktualizowano ' . $result['updated']
            . ', pominieto ' . $result['skipped'] . '.',
            Tipi::MSG_SUCCESS
        );

        return $result;
    }

    /**
     * Eksport kontaktow do CSV (separator ';', BOM — Excel otwiera bez kreatora).
     *
     * @param array{group_id?: int, status?: string, search?: string} $filters
     */
    public function exportContacts(array $filters = []): string
    {
        $rows = [];

        foreach ($this->getSubscribers(array_merge($filters, ['limit' => 5000])) as $subscriber) {
            $custom = Personalizer::decodeCustom($subscriber['custom_fields'] ?? null);

            $rows[] = [
                'email' => (string) ($subscriber['email'] ?? ''),
                'first_name' => (string) ($subscriber['first_name'] ?? ''),
                'last_name' => (string) ($subscriber['last_name'] ?? ''),
                'company' => (string) ($subscriber['company'] ?? ''),
                'outlet' => (string) ($subscriber['outlet'] ?? ''),
                'role' => (string) ($subscriber['role'] ?? ($custom['stanowisko'] ?? '')),
                'phone' => (string) ($subscriber['phone'] ?? ''),
                'groups' => str_replace(', ', '|', (string) ($subscriber['group_names'] ?? '')),
                'status' => (string) ($subscriber['status'] ?? ''),
                'legal_basis' => (string) ($subscriber['legal_basis'] ?? 'consent'),
                'consent_source' => (string) ($subscriber['consent_source'] ?? ''),
                'consent_at' => (string) ($subscriber['consent_at'] ?? ''),
                'notes' => (string) ($subscriber['notes'] ?? ''),
            ];
        }

        return ContactCsv::export($rows);
    }

    /**
     * Przykladowy plik do pobrania — pokazuje oczekiwane naglowki.
     */
    public function exportTemplateCsv(): string
    {
        return ContactCsv::export([
            [
                'email' => 'kontakt@example.org',
                'first_name' => 'Anna',
                'last_name' => 'Kowalska',
                'company' => 'Przykladowy Partner S.A.',
                'outlet' => '',
                'role' => 'Dyrektor marketingu',
                'phone' => '+48 600 000 000',
                'groups' => 'Partnerzy',
                'status' => 'active',
                'legal_basis' => 'legitimate_interest',
                'consent_source' => 'spotkanie 2026-10-02',
                'consent_at' => '2026-10-02',
                'notes' => 'Kontakt z targow sportowych',
            ],
            [
                'email' => 'redakcja@example.com',
                'first_name' => 'Jan',
                'last_name' => 'Nowak',
                'company' => '',
                'outlet' => 'Przykladowe Media',
                'role' => 'Dziennikarz sportowy',
                'phone' => '',
                'groups' => 'Media',
                'status' => 'active',
                'legal_basis' => 'legitimate_interest',
                'consent_source' => 'baza kontaktow prasowych',
                'consent_at' => '2026-09-15',
                'notes' => '',
            ],
        ]);
    }

    /**
     * Tokeny personalizacji do podpowiedzi w panelu.
     *
     * @return list<string>
     */
    public function getSupportedTokens(): array
    {
        return Personalizer::supportedTokens();
    }

    /**
     * Podglad kampanii z podmienionymi znacznikami + ostrzezenia o brakach.
     *
     * @return array{subject: string, html: string, text: string, missing: list<string>}|null
     */
    public function previewCampaign(int $campaignId, ?string $email = null): ?array
    {
        $campaign = $this->getCampaignWithTemplate($campaignId);
        if ($campaign === null) {
            return null;
        }

        $subscriber = ($email !== null && $email !== '') ? ($this->findSubscriberByEmail(strtolower(trim($email))) ?? []) : [];
        $item = array_merge($campaign, [
            'email' => $subscriber['email'] ?? ($email ?? 'odbiorca@example.com'),
            'subscriber_id' => isset($subscriber['id']) ? (int) $subscriber['id'] : null,
            'first_name' => $subscriber['first_name'] ?? '',
            'last_name' => $subscriber['last_name'] ?? '',
            'company' => $subscriber['company'] ?? '',
            'outlet' => $subscriber['outlet'] ?? '',
            'custom_fields' => $subscriber['custom_fields'] ?? null,
            'unsubscribe_token' => $subscriber['unsubscribe_token'] ?? null,
        ]);

        $mailData = $this->buildQueueMailData($item);
        if ($mailData === null) {
            return null;
        }

        $subjectTemplate = (string) ($campaign['subject_override'] ?: $campaign['template_subject'] ?: '');
        $bodyTemplate = (string) ($campaign['body_html_override'] ?: $campaign['template_body_html'] ?: '');
        $context = Personalizer::contextFromRow($item, $this->buildSiteContext($item));

        return [
            'subject' => (string) $mailData['tytul'],
            'html' => (string) $mailData['tresc'],
            'text' => (string) ($mailData['body_text'] ?? ''),
            'missing' => array_values(array_unique(array_merge(
                Personalizer::missingTokens($subjectTemplate, $context),
                Personalizer::missingTokens($bodyTemplate, $context)
            ))),
        ];
    }
}
