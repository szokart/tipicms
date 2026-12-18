<?php

declare(strict_types=1);

function tipiContentDraftJson(array $payload, int $status = 200): never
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
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        tipiContentDraftJson(['error' => 'Method not allowed'], 405);
    }
    if (!keyform::validateKey($_POST)) {
        tipiContentDraftJson(['error' => 'Nieprawidlowy token bezpieczenstwa.'], 403);
    }
    if (Tipi::isAdminDemoAccess($_SESSION['tipi_admin_access'] ?? null)) {
        tipiContentDraftJson(['error' => 'Konto DEMO nie moze zapisywac szkicow.'], 403);
    }

    $entityType = (string) ($_POST['entity_type'] ?? '');
    $entityId = (int) ($_POST['entity_id'] ?? 0);
    $json = is_string($_POST['builder_document'] ?? null) ? $_POST['builder_document'] : '';
    if (!in_array($entityType, ['page', 'post'], true) || $entityId <= 0) {
        tipiContentDraftJson(['error' => 'Nieprawidlowy obiekt szkicu.'], 400);
    }
    if ($json === '' || strlen($json) > 2097152) {
        tipiContentDraftJson(['error' => 'Dokument szkicu jest pusty albo zbyt duzy.'], 400);
    }

    $draft = ContentBuilder::saveDraft($entityType, $entityId, (int) ($_POST['base_version'] ?? 0), [
        'mode' => (string) ($_POST['content_mode'] ?? 'wysiwyg'),
        'profile' => (string) ($_POST['renderer_profile'] ?? 'bootstrap_3'),
        'document' => \Tipi\Core\ContentBuilder\Document::fromJson($json),
    ]);
    tipiContentDraftJson(['draft' => $draft]);
} catch (DomainException $e) {
    tipiContentDraftJson(['error' => $e->getMessage(), 'conflict' => true], 409);
} catch (Throwable $e) {
    if (class_exists('logger')) {
        logger::addEvent(2, __FILE__, __LINE__, 'Content Builder draft error: ' . $e->getMessage());
    }
    tipiContentDraftJson(['error' => $e->getMessage()], 400);
}
