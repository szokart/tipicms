<?php

declare(strict_types=1);

namespace Tipi\Admin;

final class AuditLog
{
    /** @param array<string, mixed>|null $details */
    public static function record(
        string $action,
        ?string $entity = null,
        ?string $entityId = null,
        ?array $details = null,
        ?int $userId = null
    ): void {
        if (!class_exists('Db')) {
            return;
        }

        try {
            $columns = \Db::getTableColumns('cms_audit_log');
            if (empty($columns)) {
                return;
            }
        } catch (\Throwable $e) {
            return;
        }

        if ($userId === null && isset($_SESSION['tipi_admin_user_id'])) {
            $userId = (int) $_SESSION['tipi_admin_user_id'];
        }

        try {
            \Db::insert('cms_audit_log', [
                'user_id' => $userId > 0 ? $userId : null,
                'action' => substr($action, 0, 100),
                'entity' => $entity !== null ? substr($entity, 0, 100) : null,
                'entity_id' => $entityId !== null ? substr($entityId, 0, 64) : null,
                'ip' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45) ?: null,
                'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255) ?: null,
                'details' => $details !== null ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
            ]);
        } catch (\Throwable $e) {
            if (class_exists('logger', false)) {
                \logger::addEvent(2, __FILE__, __LINE__, 'AuditLog::record failed: ' . $e->getMessage());
            }
        }
    }
}
