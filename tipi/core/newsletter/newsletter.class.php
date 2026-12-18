<?php

use Tipi\Module\Newsletter\MailDecorator;
use Tipi\Module\Newsletter\NewsletterSchema;
use Tipi\Security\SpamGuard;

class Newsletter extends Text
{
    /** Styl i skrypt formularza wypisujemy raz na strone. */
    private static bool $assetsRendered = false;

    public function handlePublicActions(): void
    {
        static $handled = false;
        if ($handled) {
            return;
        }
        $handled = true;

        $confirmToken = is_string($_GET['newsletter_confirm_token'] ?? null) ? trim($_GET['newsletter_confirm_token']) : '';
        if ($confirmToken !== '') {
            $this->confirmSubscription($confirmToken);
        }

        $unsubscribeToken = is_string($_GET['newsletter_unsubscribe_token'] ?? null) ? trim($_GET['newsletter_unsubscribe_token']) : '';
        if ($unsubscribeToken !== '') {
            $this->unsubscribeByToken($unsubscribeToken);
        }
    }

    public function handleSubscribe(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || empty($_POST)) {
            return;
        }

        if (($_POST['observer'] ?? '') !== 'newsletter') {
            return;
        }

        $rateBucket = 'newsletter:' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        if (class_exists(\Tipi\Security\RateLimiter::class)) {
            $limiter = new \Tipi\Security\RateLimiter();
            if ($limiter->tooManyAttempts($rateBucket, 5, 900)) {
                tipi::setMsg('Zbyt wiele prób zapisu do newslettera. Spróbuj ponownie za kilka minut.', Tipi::MSG_ERROR);
                return;
            }
            $limiter->hit($rateBucket, 900);
        }

        if (SpamGuard::inspectNewsletter($_POST) !== null) {
            tipi::setMsg('Nie udało się potwierdzić formularza. Odśwież stronę i spróbuj ponownie.', Tipi::MSG_ERROR);
            return;
        }
        $code = is_string($_POST['form_code'] ?? null) ? $_POST['form_code'] : 'default';
        $form = $this->getForm($code);
        if (empty($form['status']) || $form['code'] !== $code) {
            tipi::setMsg('Ten formularz jest niedostępny.', Tipi::MSG_ERROR);
            return;
        }
        $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
        $firstName = trim((is_string($_POST['first_name'] ?? null) ? $_POST['first_name'] : ''));
        $lastName = trim((is_string($_POST['last_name'] ?? null) ? $_POST['last_name'] : ''));
        $consentGranted = ($_POST['consent_granted'] ?? '') === '1';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            tipi::setMsg('Podaj poprawny adres e-mail.', Tipi::MSG_ERROR);
            return;
        }

        if (!$consentGranted) {
            tipi::setMsg('Aby zapisać się do newslettera, musisz wyrazić zgodę.', Tipi::MSG_ERROR);
            return;
        }

        if (isset($limiter)) {
            $bucket = 'newsletter-email:' . hash('sha256', $email);
            if ($limiter->tooManyAttempts($bucket, 3, 3600)) {
                tipi::setMsg('Spróbuj ponownie później.', Tipi::MSG_ERROR);
                return;
            }
            $limiter->hit($bucket, 3600);
        }

        $status = !empty($form['double_opt_in']) ? 'pending' : 'active';
        $confirmToken = !empty($form['double_opt_in']) ? $this->generateToken() : null;
        $unsubscribeToken = $this->generateToken();
        $payload = [
            'email' => $email,
            'first_name' => $this->normalizeNullable($firstName),
            'last_name' => $this->normalizeNullable($lastName),
            'status' => $status,
            'source' => 'frontend',
            'consent_granted' => 1,
            'consent_label' => $this->normalizeNullable($form['consent_label'] ?? ''),
            'consent_text' => $this->normalizeNullable($form['description'] ?? ''),
            'consent_ip' => $this->resolveRemoteIp(),
            'consent_at' => date('Y-m-d H:i:s'),
            'confirm_token' => $confirmToken,
            'confirm_requested_at' => !empty($form['double_opt_in']) ? date('Y-m-d H:i:s') : null,
            'confirmed_at' => empty($form['double_opt_in']) ? date('Y-m-d H:i:s') : null,
            'unsubscribe_token' => $unsubscribeToken,
            'unsubscribed_at' => null,
            // Zapis publiczny zawsze opiera sie na zgodzie wlasciciela adresu.
            'legal_basis' => 'consent',
            'consent_source' => 'formularz www: ' . $this->describeFormSource($form),
        ];

        try {
            $existing = $this->findSubscriberByEmail($email);
            if ($existing !== null) {
                $subscriberId = (int) $existing['id'];

                if (!empty($existing['unsubscribe_token'])) {
                    $payload['unsubscribe_token'] = (string) $existing['unsubscribe_token'];
                }

                // Adres juz aktywny: nie ujawniamy tego i nie resetujemy
                // statusu do "pending" — to byloby narzedzie do wypisywania
                // kogos z newslettera przez podanie jego adresu.
                if (($existing['status'] ?? '') === 'active') {
                    tipi::setMsg(
                        (string) ($form['success_message'] ?? 'Dziękujemy. Adres jest zapisany do newslettera.'),
                        Tipi::MSG_SUCCESS
                    );
                    $_POST = [];
                    return;
                }

                if (!Db::update('newsletter_subscribers', $payload, ['id' => $subscriberId, 'status' => $existing['status']])) {
                    throw new RuntimeException('Błąd aktualizacji subskrybenta.');
                }
                $this->attachFormGroups($subscriberId, $form);

                if (!empty($form['double_opt_in'])) {
                    $subscriber = array_merge($existing, $payload);
                    $subscriber['id'] = $subscriberId;
                    if (!$this->sendDoubleOptInMail($form, $subscriber)) {
                        tipi::setMsg('Adres zapisano jako oczekujący, ale nie udało się wysłać wiadomości potwierdzającej. Skontaktuj się z nami.', Tipi::MSG_ERROR);
                        $this->logEvent($subscriberId, $email, 'failed', 'Nie udalo sie wyslac maila potwierdzajacego zapis.');
                        return;
                    }

                    $this->logEvent($subscriberId, $email, 'queued', 'Ponowny zapis — wyslano mail potwierdzajacy.');
                    tipi::setMsg((string) ($form['success_message'] ?? 'Sprawdź skrzynkę e-mail i potwierdź zapis do newslettera.'), Tipi::MSG_SUCCESS);
                    $_POST = [];
                    return;
                }

                $this->logEvent($subscriberId, $email, 'queued', 'Zapis przez formularz (bez double opt-in).');
                tipi::setMsg('Dziękujemy. Adres został zapisany do newslettera.', Tipi::MSG_SUCCESS);
                $_POST = [];
                return;
            }

            if (!Db::insert('newsletter_subscribers', $payload)) {
                throw new RuntimeException('Błąd zapisu subskrybenta.');
            }
            $subscriberId = (int) Db::lastInsertId();
            $subscriber = array_merge($payload, ['id' => $subscriberId]);
            $this->attachFormGroups($subscriberId, $form);

            if (!empty($form['double_opt_in'])) {
                if (!$this->sendDoubleOptInMail($form, $subscriber)) {
                    tipi::setMsg('Adres zapisano jako oczekujący, ale nie udało się wysłać wiadomości potwierdzającej. Skontaktuj się z nami.', Tipi::MSG_ERROR);
                    $this->logEvent($subscriberId, $email, 'failed', 'Nie udalo sie wyslac maila potwierdzajacego zapis.');
                    return;
                }
            }

            $successMessage = !empty($form['double_opt_in'])
                ? (string) ($form['success_message'] ?? 'Sprawdź skrzynkę e-mail i potwierdź zapis do newslettera.')
                : 'Dziękujemy. Adres został zapisany do newslettera.';

            $this->logEvent($subscriberId, $email, 'queued', 'Nowy zapis przez formularz www.');
            tipi::setMsg($successMessage, Tipi::MSG_SUCCESS);
            $_POST = [];
        } catch (Exception $e) {
            logger::addEvent(3, __FILE__, __LINE__, 'Blad zapisu subskrybenta newslettera: ' . $e->getMessage());
            tipi::setMsg((string) ($form['error_message'] ?? 'Nie udało się zapisać do newslettera.'), Tipi::MSG_ERROR);
        }
    }

    /**
     * Formularz zapisu.
     *
     * @param string $code  kod formularza z tabeli newsletter_forms
     * @param bool   $compact wariant do stopki serwisu (bez pol imienia)
     */
    public function renderForm(string $code = 'default', bool $compact = false): string
    {
        $form = $this->getForm($code);
        if (empty($form['status'])) {
            return '';
        }

        $settings = $this->moduleSettings();
        $privacyUrl = trim((string) ($form['privacy_url'] ?? '')) !== ''
            ? (string) $form['privacy_url']
            : (string) $settings['privacy_url'];

        $formData = [
            'first_name' => (is_string($_POST['first_name'] ?? null) ? $_POST['first_name'] : ''),
            'last_name' => (is_string($_POST['last_name'] ?? null) ? $_POST['last_name'] : ''),
            'email' => (is_string($_POST['email'] ?? null) ? $_POST['email'] : ''),
            'consent_granted' => !empty($_POST['consent_granted']),
        ];

        // Unikalny sufiks id — formularz moze byc na stronie dwa razy
        // (stopka + strona /newsletter), a duplikaty id lamia dostepnosc.
        static $instance = 0;
        $uid = $this->formUid((string) $form['code'], $compact) . '-' . ++$instance;
        $accent = self::accent($settings);

        ob_start();

        // Styl i skrypt komponentu wypisujemy raz na strone, nawet gdy
        // formularz jest w stopce i jednoczesnie w tresci strony.
        if (!self::$assetsRendered) {
            self::$assetsRendered = true;
            $this->renderFormAssets();
        }
        ?>
<div class="tipi-newsletter-form-wrap<?php echo $compact ? ' tipi-newsletter-form-wrap--compact' : ''; ?>">
    <?php if (tipi::hasMessages()) { tipi::echoMsg(); } ?>
    <form method="post" action="" class="tipi-newsletter-form" style="--newsletter-accent:<?php echo $accent; ?>">
        <input type="hidden" name="observer" value="newsletter">
        <input type="hidden" name="form_code" value="<?php echo htmlspecialchars((string) $form['code'], ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="keyform" value="<?php echo keyform::getKf(); ?>">
        <input type="hidden" name="keysec" value="<?php echo SpamGuard::issueToken()['token']; ?>">

        <?php if (!empty($form['title']) && !$compact): ?>
            <h3><?php echo htmlspecialchars((string) $form['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
        <?php endif; ?>

        <?php if (!empty($form['description']) && !$compact): ?>
            <p><?php echo nl2br(htmlspecialchars((string) $form['description'], ENT_QUOTES, 'UTF-8')); ?></p>
        <?php endif; ?>

        <?php if (!$compact): ?>
        <div class="form-group">
            <label for="<?php echo $uid; ?>-first-name">Imię</label>
            <input type="text" id="<?php echo $uid; ?>-first-name" name="first_name" class="form-control" autocomplete="given-name" value="<?php echo htmlspecialchars($formData['first_name'], ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div class="form-group">
            <label for="<?php echo $uid; ?>-last-name">Nazwisko</label>
            <input type="text" id="<?php echo $uid; ?>-last-name" name="last_name" class="form-control" autocomplete="family-name" value="<?php echo htmlspecialchars($formData['last_name'], ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <?php endif; ?>

        <div class="form-group">
            <label for="<?php echo $uid; ?>-email"<?php echo $compact ? ' class="sr-only"' : ''; ?>>Adres e-mail</label>
            <input type="email" id="<?php echo $uid; ?>-email" name="email" class="form-control" required="required"
                   autocomplete="email"
                   <?php echo $compact ? 'placeholder="Twój adres e-mail"' : ''; ?>
                   value="<?php echo htmlspecialchars($formData['email'], ENT_QUOTES, 'UTF-8'); ?>">
        </div>

        <!-- pole-pulapka na boty: ukryte dla uzytkownika -->
        <div style="position:absolute;left:-9999px;" aria-hidden="true">
            <label for="<?php echo $uid; ?>-website">Nie wypełniaj tego pola</label>
            <input type="text" id="<?php echo $uid; ?>-website" name="website" tabindex="-1" autocomplete="off" value="">
        </div>

        <?php
        // Celowo BEZ klasy "checkbox": motyw serwisu ma regule
        // `.checkbox input[type=checkbox] { display: none }` i rysuje wlasny
        // wskaznik osobnym spanem. Bez niego pole bylo niewidoczne, a ukryte
        // pole nie pokazuje komunikatu walidacji przegladarki.
        ?>
        <div class="tipi-newsletter-consent">
            <label class="tipi-newsletter-consent__label" for="<?php echo $uid; ?>-consent">
                <input type="checkbox" class="tipi-newsletter-consent__box" id="<?php echo $uid; ?>-consent"
                       name="consent_granted" value="1"
                       aria-describedby="<?php echo $uid; ?>-consent-error"
                       <?php echo $formData['consent_granted'] ? 'checked' : ''; ?>>
                <span class="tipi-newsletter-consent__text">
                    <?php echo htmlspecialchars((string) ($form['consent_label'] ?? 'Wyrażam zgodę na przetwarzanie danych w celu otrzymywania newslettera.'), ENT_QUOTES, 'UTF-8'); ?>
                    <?php if ($privacyUrl !== ''): ?>
                        <a href="<?php echo htmlspecialchars($privacyUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">Polityka prywatności</a>.
                    <?php endif; ?>
                </span>
            </label>
            <p class="tipi-newsletter-consent__error" id="<?php echo $uid; ?>-consent-error" role="alert" hidden>
                Zaznacz zgodę, żeby zapisać się do newslettera.
            </p>
        </div>

        <div class="form-group" style="margin-top: 15px;">
            <button type="submit" class="btn btn-submit" style="background:var(--newsletter-accent);color:#fff"><?php echo htmlspecialchars((string) ($form['submit_label'] ?? 'Zapisz mnie'), ENT_QUOTES, 'UTF-8'); ?></button>
        </div>

        <?php if (!empty($form['double_opt_in'])): ?>
            <p class="tipi-newsletter-note"><small>Wyślemy wiadomość z linkiem potwierdzającym zapis. Z newslettera możesz wypisać się w każdej chwili jednym kliknięciem.</small></p>
        <?php else: ?>
            <p class="tipi-newsletter-note"><small>Z newslettera możesz wypisać się w każdej chwili jednym kliknięciem.</small></p>
        <?php endif; ?>
    </form>
</div>
        <?php

        return trim((string) ob_get_clean());
    }

    /**
     * Styl i obsluga komunikatu o braku zgody.
     *
     * Checkbox jest natywny i widoczny — motyw serwisu ukrywa pola z klasa
     * "checkbox", a ukryte pole nie pokazuje komunikatu walidacji, wiec
     * uzytkownik nie wiedzial, dlaczego formularz sie nie wysyla.
     */
    private function renderFormAssets(): void
    {
        ?>
<style>
.tipi-newsletter-form .form-control { width: 100%; margin-bottom: 8px; }
.tipi-newsletter-consent { margin: 10px 0 4px; }
.tipi-newsletter-consent__label {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    font-weight: 400;
    line-height: 1.45;
    cursor: pointer;
    margin: 0;
}
.tipi-newsletter-consent__box {
    display: inline-block !important;
    appearance: auto;
    -webkit-appearance: checkbox;
    width: 17px;
    height: 17px;
    min-width: 17px;
    margin: 2px 0 0;
    flex: 0 0 auto;
    opacity: 1;
    position: static;
    accent-color: var(--newsletter-accent);
    cursor: pointer;
}
.tipi-newsletter-consent__text { display: block; font-size: 12px; line-height: 1.45; }
.tipi-newsletter-consent__text a,
.tipi-newsletter-consent__text a:hover {
    font-size: inherit !important;
    font-weight: inherit !important;
    line-height: inherit !important;
    letter-spacing: normal !important;
    text-transform: none !important;
    display: inline !important;
    padding: 0 !important;
}
.tipi-newsletter-consent__error {
    margin: 6px 0 0;
    font-size: 12px;
    font-weight: 700;
    color: #e2574c;
}
.tipi-newsletter-note { font-size: 11px; opacity: .75; margin-top: 8px; }
.tipi-newsletter-form .sr-only {
    position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px;
    overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0;
}
</style>
<script>
(function () {
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || !form.classList || !form.classList.contains('tipi-newsletter-form')) {
            return;
        }

        var box = form.querySelector('.tipi-newsletter-consent__box');
        var error = form.querySelector('.tipi-newsletter-consent__error');
        if (!box || !error) {
            return;
        }

        if (box.checked) {
            error.hidden = true;
            return;
        }

        // Komunikat w stronie, nie tylko bąbelek przeglądarki — w stopce
        // bąbelek łatwo przeoczyć.
        event.preventDefault();
        error.hidden = false;
        box.focus();
    });
}());
</script>
        <?php
    }

    private static function accent(array $settings): string
    {
        $color = (string) ($settings['accent_color'] ?? '');
        return preg_match('/^#[a-f0-9]{6}$/iD', $color) ? $color : '#166075';
    }

    private function formUid(string $code, bool $compact): string
    {
        $slug = preg_replace('~[^a-z0-9]+~', '-', strtolower($code)) ?? 'default';

        return 'newsletter-' . trim($slug, '-') . ($compact ? '-compact' : '');
    }

    public function getForm(string $code = 'default'): array
    {
        $code = trim($code) !== '' ? trim($code) : 'default';

        try {
            $row = Db::fetch(Db::select('newsletter_forms', ['code' => $code], '*', 'id ASC', '1'));
            if ($row !== false) {
                return $row;
            }
        } catch (Exception $e) {
            logger::addEvent(2, __FILE__, __LINE__, 'Blad odczytu formularza newslettera: ' . $e->getMessage());
        }

        return [
            'code' => 'default',
            'title' => 'Zapisz się do newslettera',
            'description' => 'Otrzymuj aktualności prosto na swój e-mail.',
            'consent_label' => 'Wyrażam zgodę na przetwarzanie danych w celu otrzymywania newslettera.',
            'submit_label' => 'Zapisz mnie',
            'success_message' => 'Sprawdź skrzynkę e-mail i potwierdź zapis do newslettera.',
            'error_message' => 'Nie udało się zapisać do newslettera. Sprawdź formularz i spróbuj ponownie.',
            'double_opt_in' => 1,
            'status' => 1,
        ];
    }

    /**
     * Krotki opis zrodla zgody — ladnie czyta sie w panelu i w eksporcie.
     *
     * @param array<string, mixed> $form
     */
    private function describeFormSource(array $form): string
    {
        $code = trim((string) ($form['code'] ?? 'default'));
        $path = strtok((string) ($_SERVER['REQUEST_URI'] ?? ''), '?');

        return $code . ($path !== false && $path !== '' ? ' (' . $path . ')' : '');
    }

    /**
     * Listy przypisywane zapisom z formularza (np. "Zainteresowani").
     *
     * @param array<string, mixed> $form
     */
    private function attachFormGroups(int $subscriberId, array $form): void
    {
        if ($subscriberId <= 0) {
            return;
        }

        $groupIds = [];
        foreach (preg_split('~[^0-9]+~', (string) ($form['group_ids'] ?? '')) ?: [] as $value) {
            $groupId = (int) $value;
            if ($groupId > 0 && !in_array($groupId, $groupIds, true)) {
                $groupIds[] = $groupId;
            }
        }

        foreach ($groupIds as $groupId) {
            try {
                if (!Db::fetch(Db::select('newsletter_groups', ['id' => $groupId, 'status' => 1], 'id'))) {
                    continue;
                }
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
            } catch (Exception $e) {
                logger::addEvent(2, __FILE__, __LINE__, 'Blad przypisania grupy newslettera: ' . $e->getMessage());
            }
        }
    }

    private function confirmSubscription(string $token): void
    {
        $subscriber = $this->findSubscriberByConfirmToken($token);
        if ($subscriber === null) {
            tipi::setMsg('Link potwierdzający jest nieprawidłowy lub wygasł.', Tipi::MSG_ERROR);
            return;
        }

        if (($subscriber['status'] ?? '') === 'active' && empty($subscriber['confirm_token'])) {
            tipi::setMsg('Ten adres jest już aktywny w newsletterze.', Tipi::MSG_SUCCESS);
            return;
        }

        $changed = Db::update('newsletter_subscribers', [
            'status' => 'active',
            'confirm_token' => null,
            'confirmed_at' => date('Y-m-d H:i:s'),
            'unsubscribe_token' => !empty($subscriber['unsubscribe_token']) ? (string) $subscriber['unsubscribe_token'] : $this->generateToken(),
            'unsubscribed_at' => null,
            'bounce_count' => 0,
        ], ['id' => (int) $subscriber['id'], 'confirm_token' => $token, 'status' => 'pending']);
        if (Db::rowCount($changed) !== 1) {
            tipi::setMsg('Link potwierdzający wygasł.', Tipi::MSG_ERROR);
            return;
        }

        $this->logEvent((int) $subscriber['id'], (string) ($subscriber['email'] ?? ''), 'queued', 'Potwierdzono zapis (double opt-in).');
        tipi::setMsg('Adres e-mail został potwierdzony i aktywowany w newsletterze.', Tipi::MSG_SUCCESS);
    }

    private function unsubscribeByToken(string $token): void
    {
        $subscriber = $this->findSubscriberByUnsubscribeToken($token);
        if ($subscriber === null) {
            tipi::setMsg('Link wypisu jest nieprawidłowy lub wygasł.', Tipi::MSG_ERROR);
            return;
        }

        if (($subscriber['status'] ?? '') === 'unsubscribed') {
            tipi::setMsg('Ten adres jest już wypisany z newslettera.', Tipi::MSG_SUCCESS);
            return;
        }

        $changed = Db::update('newsletter_subscribers', [
            'status' => 'unsubscribed',
            'confirm_token' => null,
            'unsubscribed_at' => date('Y-m-d H:i:s'),
        ], ['id' => (int) $subscriber['id'], 'unsubscribe_token' => $token]);
        if (Db::rowCount($changed) !== 1) {
            tipi::setMsg('Nie udało się zapisać wypisu.', Tipi::MSG_ERROR);
            return;
        }

        // Proces wysyłki sprawdza status ponownie po przejęciu każdej pozycji.
        $this->logEvent((int) $subscriber['id'], (string) ($subscriber['email'] ?? ''), 'unsubscribed', 'Wypis z linku w wiadomosci.');
        tipi::setMsg('Adres został wypisany z newslettera. Nie będziemy więcej wysyłać wiadomości na ten adres.', Tipi::MSG_SUCCESS);
    }

    private function sendDoubleOptInMail(array $form, array $subscriber): bool
    {
        $confirmToken = trim((string) ($subscriber['confirm_token'] ?? ''));
        if ($confirmToken === '') {
            return false;
        }

        $sender = $this->resolveSenderAddress();
        if ($sender === null) {
            logger::addEvent(2, __FILE__, __LINE__, 'Brak poprawnego adresu nadawcy dla double opt-in newslettera.');
            return false;
        }

        $actionBaseUrl = $this->resolveActionBaseUrl();
        if ($actionBaseUrl === null) {
            logger::addEvent(2, __FILE__, __LINE__, 'Brak publicznej strony newslettera do obslugi double opt-in.');
            return false;
        }

        $confirmUrl = $actionBaseUrl . '?newsletter_confirm_token=' . rawurlencode($confirmToken);
        $unsubscribeUrl = $actionBaseUrl . '?newsletter_unsubscribe_token=' . rawurlencode((string) ($subscriber['unsubscribe_token'] ?? ''));
        $siteName = (string) (Wind::getInfo('site_name') ?: Wind::getInfo('meta_title') ?: ($_SERVER['HTTP_HOST'] ?? 'TIPIcms'));
        $firstName = trim((string) ($subscriber['first_name'] ?? ''));
        $intro = !empty($form['description']) ? nl2br(htmlspecialchars((string) $form['description'], ENT_QUOTES, 'UTF-8')) : 'Kliknij poniższy przycisk, aby potwierdzić zapis.';

        $settings = $this->moduleSettings();
        $fromName = trim((string) $settings['from_name']) !== '' ? (string) $settings['from_name'] : $siteName;

        $accent = self::accent($settings);
        $button = htmlspecialchars($settings['confirm_label'] ?: 'Potwierdź zapis', ENT_QUOTES, 'UTF-8');
        $html = '<p>Witaj' . ($firstName !== '' ? ' ' . htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8') : '') . ',</p>'
            . '<p>' . $intro . '</p>'
            . '<p><a href="' . htmlspecialchars($confirmUrl, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;padding:12px 18px;background:' . $accent . ';color:#fff;text-decoration:none;border-radius:4px;">' . $button . '</a></p>'
            . '<p style="font-size:12px;color:#777;">Jeśli link nie działa, skopiuj adres do przeglądarki:<br>'
            . htmlspecialchars($confirmUrl, ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p>Jeśli to nie Ty zapisywałeś(-aś) się na newsletter, zignoruj tę wiadomość – bez potwierdzenia nie wyślemy nic więcej.</p>';

        $html = MailDecorator::ensureUnsubscribeHtml(
            $html,
            $unsubscribeUrl,
            (string) $settings['footer_text'],
            (string) $settings['privacy_url']
        );

        $mail = [
            'nadawca' => $sender,
            'odbiorca' => (string) $subscriber['email'],
            'tytul' => $settings['confirm_subject'] ?: 'Potwierdź zapis do newslettera – ' . $siteName,
            'from_name' => $fromName,
            'tresc' => $html,
            'body_text' => MailDecorator::ensureUnsubscribeText(MailDecorator::htmlToText($html), $unsubscribeUrl),
            'skip_template' => true,
            'headers' => MailDecorator::bulkHeaders($unsubscribeUrl, (string) $settings['unsubscribe_mailto']),
        ];

        if (!Wind::sendMail($mail)) {
            logger::addEvent(
                2,
                __FILE__,
                __LINE__,
                'Nie udalo sie wyslac maila double opt-in: ' . (Wind::getLastMailError() ?? 'brak szczegolow')
            );

            return false;
        }

        return true;
    }

    private function resolveActionBaseUrl(): ?string
    {
        return NewsletterSchema::publicUrl();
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

    private function findSubscriberByConfirmToken(string $token): ?array
    {
        $row = Db::fetch(Db::select('newsletter_subscribers', ['confirm_token' => $token], '*', null, '1'));
        return $row === false ? null : $row;
    }

    private function findSubscriberByUnsubscribeToken(string $token): ?array
    {
        $row = Db::fetch(Db::select('newsletter_subscribers', ['unsubscribe_token' => $token], '*', null, '1'));
        return $row === false ? null : $row;
    }

    /**
     * Wpis do logu modulu — slad zgody i wypisu widoczny w panelu.
     */
    private function logEvent(?int $subscriberId, string $email, string $event, ?string $message = null): void
    {
        try {
            Db::insert('newsletter_logs', [
                'campaign_id' => null,
                'subscriber_id' => ($subscriberId !== null && $subscriberId > 0) ? $subscriberId : null,
                'email' => $email !== '' ? $email : null,
                'event' => $event,
                'message' => $message,
            ]);
        } catch (Exception $e) {
            logger::addEvent(2, __FILE__, __LINE__, 'Blad zapisu logu newslettera (public): ' . $e->getMessage());
        }
    }

    /**
     * Ustawienia modulu zapisane w panelu (stopka, nadawca, polityka).
     *
     * @return array<string, string>
     */
    private function moduleSettings(): array
    {
        static $settings = null;
        if (is_array($settings)) {
            return $settings;
        }

        $settings = ['from_name' => '', 'footer_text' => '', 'unsubscribe_mailto' => '', 'privacy_url' => '', 'accent_color' => '', 'confirm_label' => '', 'confirm_subject' => ''];

        try {
            foreach (Db::fetchAll(Db::select('newsletter_settings', null, 'name, value')) as $row) {
                $name = (string) ($row['name'] ?? '');
                if (array_key_exists($name, $settings)) {
                    $settings[$name] = (string) ($row['value'] ?? '');
                }
            }
        } catch (Exception $e) {
            logger::addEvent(1, __FILE__, __LINE__, 'Brak tabeli ustawien newslettera: ' . $e->getMessage());
        }

        return $settings;
    }

    private function generateToken(): string
    {
        try {
            return bin2hex(random_bytes(32));
        } catch (Exception $e) {
            return sha1(uniqid('newsletter', true) . microtime(true));
        }
    }

    private function findSubscriberByEmail(string $email): ?array
    {
        $row = Db::fetch(Db::select('newsletter_subscribers', ['email' => $email], '*', null, '1'));
        return $row === false ? null : $row;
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
}
