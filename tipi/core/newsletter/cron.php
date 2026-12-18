<?php

$moduleClass = ROOT_DIR . 'tipiadmin/tipi/core/newsletter/newsletter.class.php';
if (!file_exists($moduleClass)) {
    logger::addEvent(2, __FILE__, __LINE__, 'Nie znaleziono klasy adminowej newslettera dla cron.');
    return;
}

require_once $moduleClass;

$newsletterModule = new NewsletterModule();

// Po przerwaniu połączenia wynik SMTP może być nieznany. Ponowienie wymaga decyzji operatora.
Db::query(
    "UPDATE {prefix}newsletter_queue_items
     SET status = 'failed', last_error = 'Przerwany proces. Przed ponowieniem sprawdź log SMTP.'
     WHERE status = 'processing' AND locked_at < DATE_SUB(NOW(), INTERVAL 30 MINUTE)"
);

$result = $newsletterModule->processQueueBatch();

if (!empty($result['throttled'])) {
    logger::addEvent(1, __FILE__, __LINE__, 'Newsletter cron: ' . (string) ($result['message'] ?? 'wstrzymano przez limit.'));
    return;
}

if ((int) ($result['processed'] ?? 0) === 0) {
    return;
}

logger::addEvent(
    (int) ($result['failed'] ?? 0) > 0 ? 2 : 1,
    __FILE__,
    __LINE__,
    'Newsletter cron: processed=' . (int) ($result['processed'] ?? 0)
    . ', sent=' . (int) ($result['sent'] ?? 0)
    . ', failed=' . (int) ($result['failed'] ?? 0)
    . ', limit=' . (int) ($result['limit'] ?? 0)
);
