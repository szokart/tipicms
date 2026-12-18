<?php

global $infosite;
global $index;
global $parameters;
global $framework;
global $sky;

$infosite['module'] = 'newsletter';
$infosite['name_site'] = 'Newsletter';

require_once __DIR__ . '/newsletter.class.php';

global $newsletterModule;
$newsletterModule = new NewsletterModule();

$newsletterGuard = static fn(): bool => $newsletterModule->validateAction();

$newsletterFail = static function (string $prefix) use ($newsletterModule): void {
    $errors = $newsletterModule->getErrors();
    tipi::setMsg($prefix . ($errors === [] ? '' : ' ' . implode('; ', $errors)), Tipi::MSG_ERROR);
};

switch ($parameters[1] ?? null) {
    case null:
    case 'edit':
    case 'new':
    case 'group-edit':
    case 'group-new':
    case 'template-edit':
    case 'template-new':
    case 'campaign-edit':
    case 'campaign-new':
    case 'campaigns':
    case 'groups':
    case 'templates':
    case 'import':
    case 'report':
    case 'logs':
    case 'settings':
        include($index->framework($infosite));
        break;

    case 'save-bulk':
        if (!$newsletterModule->saveBulk()) {
            $newsletterFail('Blad zapisu wsadowego:');
        }
        framework::Redirect('');
        break;

    case 'save':
        if (!$newsletterModule->saveSubscriber()) {
            $newsletterFail('Blad zapisu subskrybenta:');
        }
        framework::Redirect('');
        break;

    case 'del':
        if ($newsletterGuard() && !$newsletterModule->deleteSubscriber((int) ($_POST['id'] ?? 0))) {
            $newsletterFail('Blad usuwania subskrybenta:');
        }
        framework::Redirect('');
        break;

    case 'group-save':
        if (!$newsletterModule->saveGroup()) {
            $newsletterFail('Blad zapisu grupy:');
        }
        framework::Redirect('groups');
        break;

    case 'group-del':
        if ($newsletterGuard() && !$newsletterModule->deleteGroup((int) ($_POST['id'] ?? 0))) {
            $newsletterFail('Blad usuwania grupy:');
        }
        framework::Redirect('groups');
        break;

    case 'template-save':
        if (!$newsletterModule->saveTemplate()) {
            $newsletterFail('Blad zapisu szablonu:');
        }
        framework::Redirect('templates');
        break;

    case 'template-del':
        if ($newsletterGuard() && !$newsletterModule->deleteTemplate((int) ($_POST['id'] ?? 0))) {
            $newsletterFail('Blad usuwania szablonu:');
        }
        framework::Redirect('templates');
        break;

    case 'campaign-save':
        if (!$newsletterModule->saveCampaign()) {
            $newsletterFail('Blad zapisu kampanii:');
        }
        framework::Redirect('campaigns');
        break;

    case 'campaign-del':
        if ($newsletterGuard() && !$newsletterModule->deleteCampaign((int) ($_POST['id'] ?? 0))) {
            $newsletterFail('Blad usuwania kampanii:');
        }
        framework::Redirect('campaigns');
        break;

    case 'queue':
        if ($newsletterGuard() && !$newsletterModule->queueCampaign((int) ($_POST['id'] ?? 0))) {
            $newsletterFail('Blad kolejkowania kampanii:');
        }
        framework::Redirect('campaigns');
        break;

    case 'campaign-copy':
        if ($newsletterGuard() && $newsletterModule->duplicateCampaign((int) ($_POST['id'] ?? 0))) {
            // Od razu na edycje kopii — i tak trzeba zmienic odbiorcow.
            framework::Redirect('campaign-edit/' . $newsletterModule->getLastInsertedId());
            break;
        }

        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
            $newsletterFail('Blad kopiowania kampanii:');
        }
        framework::Redirect('campaigns');
        break;

    case 'cancel':
        if ($newsletterGuard() && !$newsletterModule->cancelCampaign((int) ($_POST['id'] ?? 0))) {
            $newsletterFail('Blad wstrzymywania kampanii:');
        }
        framework::Redirect('campaigns');
        break;

    case 'queue-clear':
        if ($newsletterGuard() && !$newsletterModule->clearQueue((int) ($_POST['id'] ?? 0))) {
            $newsletterFail('Blad czyszczenia kolejki:');
        }
        framework::Redirect('campaigns');
        break;

    case 'queue-retry':
        if ($newsletterGuard() && !$newsletterModule->retryFailedQueue((int) ($_POST['id'] ?? 0))) {
            $newsletterFail('Blad ponawiania wysylki:');
        }
        framework::Redirect('campaigns');
        break;

    case 'send-test':
        if (!$newsletterModule->sendTestMail((int) ($_POST['id'] ?? 0), (string) ($_POST['test_email'] ?? ''))) {
            $newsletterFail('Wysylka testowa nie powiodla sie:');
        }
        framework::Redirect('campaign-edit/' . (int) ($_POST['id'] ?? 0));
        break;

    case 'repair':
        if ($newsletterGuard()) {
            $newsletterModule->repairCounters();
        }
        framework::Redirect('');
        break;

    case 'settings-save':
        if (!$newsletterModule->saveSettings()) {
            $newsletterFail('Blad zapisu ustawien mailingu:');
        }
        framework::Redirect('settings');
        break;

    case 'import-run':
        if ($newsletterModule->importContacts() === null) {
            $newsletterFail('Import kontaktow nie powiodl sie:');
        }
        framework::Redirect('import');
        break;

    case 'export':
        if (!$newsletterGuard()) {
            framework::Redirect('');
            break;
        }

        $csv = $newsletterModule->exportContacts([
            'group_id' => (int) ($_POST['group_id'] ?? 0),
            'status' => (string) ($_POST['status'] ?? ''),
            'search' => (string) ($_POST['search'] ?? ''),
        ]);

        if (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="kontakty-newsletter-' . date('Y-m-d') . '.csv"');
        header('Content-Length: ' . strlen($csv));
        echo $csv;
        exit;

    case 'export-template':
        $csv = $newsletterModule->exportTemplateCsv();

        if (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="wzor-importu-kontaktow.csv"');
        header('Content-Length: ' . strlen($csv));
        echo $csv;
        exit;

    case 'process-queue':
        if (!$newsletterGuard()) {
            framework::Redirect('campaigns');
            break;
        }

        $summary = $newsletterModule->processQueueNow();

        if (!empty($summary['throttled']) && (int) ($summary['processed'] ?? 0) === 0) {
            tipi::setMsg((string) ($summary['message'] ?? 'Wysylka wstrzymana przez limit.'), Tipi::MSG_ERROR);
        } elseif ((int) ($summary['processed'] ?? 0) === 0) {
            tipi::setMsg('Kolejka newslettera byla pusta.', Tipi::MSG_SUCCESS);
        } else {
            $message = 'Manualna wysylka zakonczona: przetworzono ' . (int) ($summary['processed'] ?? 0)
                . ', wyslano ' . (int) ($summary['sent'] ?? 0)
                . ', bledy ' . (int) ($summary['failed'] ?? 0) . '.';

            if (!empty($summary['throttled'])) {
                $message .= ' ' . (string) ($summary['message'] ?? '');
            }

            tipi::setMsg($message, (int) ($summary['failed'] ?? 0) > 0 ? Tipi::MSG_ERROR : Tipi::MSG_SUCCESS);
        }

        framework::Redirect('campaigns');
        break;

    default:
        include($index->framework($infosite));
        break;
}
