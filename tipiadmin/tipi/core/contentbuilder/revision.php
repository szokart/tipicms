<?php

declare(strict_types=1);

function tipiContentRevisionJson(array $payload, int $status = 200): never
{
    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

try {
    $entityType = (string) ($_REQUEST['entity_type'] ?? '');
    $entityId = (int) ($_REQUEST['entity_id'] ?? 0);
    if (!in_array($entityType, ['page', 'post'], true) || $entityId <= 0) {
        tipiContentRevisionJson(['error' => 'Nieprawidlowy obiekt.'], 400);
    }

    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if ($method === 'GET') {
        tipiContentRevisionJson(['revisions' => ContentBuilder::getRevisions($entityType, $entityId)]);
    }
    if ($method !== 'POST') {
        tipiContentRevisionJson(['error' => 'Method not allowed'], 405);
    }
    if (!keyform::validateKey($_POST)) {
        tipiContentRevisionJson(['error' => 'Nieprawidlowy token bezpieczenstwa.'], 403);
    }
    if (Tipi::isAdminDemoAccess($_SESSION['tipi_admin_access'] ?? null)) {
        tipiContentRevisionJson(['error' => 'Konto DEMO nie moze publikowac ani przywracac wersji.'], 403);
    }

    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'publish') {
        $version = ContentBuilder::publishDraft($entityType, $entityId, (int) ($_POST['base_version'] ?? 0));
        tipiContentRevisionJson(['published' => true, 'version' => $version]);
    }
    if ($action === 'rollback') {
        $version = ContentBuilder::rollback($entityType, $entityId, (int) ($_POST['version'] ?? 0));
        tipiContentRevisionJson(['rolled_back' => true, 'version' => $version]);
    }
    tipiContentRevisionJson(['error' => 'Nieprawidlowa operacja.'], 400);
} catch (DomainException $e) {
    tipiContentRevisionJson(['error' => $e->getMessage(), 'conflict' => true], 409);
} catch (Throwable $e) {
    if (class_exists('logger')) {
        logger::addEvent(2, __FILE__, __LINE__, 'Content Builder revision error: ' . $e->getMessage());
    }
    tipiContentRevisionJson(['error' => $e->getMessage()], 400);
}
