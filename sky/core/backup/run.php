<?php

/**
 * Cron TIPIcms 2.7.3 - wbudowany backup (DB + uploady) z retencja.
 *
 * Rejestracja w tabeli `cron`: module = "backup", param = "run", dotime wg
 * harmonogramu (jak inne zadania cron). Uruchamiane przez sky/cron.php.
 *
 * Konfiguracja przez zmienne srodowiskowe (opcjonalne):
 *   TIPI_BACKUP_RETENTION  liczba zestawow do zachowania (domyslnie 7)
 *   TIPI_BACKUP_TARGETS    "db,files" | "db" | "files" (domyslnie oba)
 *   TIPI_BACKUP_ROOTS      katalogi uploadow, np. "media,files" (domyslnie media,files)
 */

if (!class_exists('TipiBackup', false)) {
    $backupClass = dirname(__DIR__) . '/backup.php';
    if (is_file($backupClass)) {
        require_once $backupClass;
    }
}

if (!class_exists('TipiBackup', false)) {
    if (class_exists('logger', false)) {
        logger::addEvent(3, __FILE__, __LINE__, 'Backup: brak klasy TipiBackup (sky/core/backup.php).');
    }
    return;
}

$root = defined('ROOT_DIR') ? ROOT_DIR : dirname(__DIR__, 3) . DIRECTORY_SEPARATOR;

$retentionEnv = getenv('TIPI_BACKUP_RETENTION');
$retention = ($retentionEnv !== false && $retentionEnv !== '')
    ? (int) $retentionEnv
    : TipiBackup::DEFAULT_RETENTION;

$targetsEnv = getenv('TIPI_BACKUP_TARGETS');
$doDb = true;
$doFiles = true;
if ($targetsEnv !== false && $targetsEnv !== '') {
    $targets = array_filter(array_map('trim', explode(',', strtolower($targetsEnv))));
    $doDb = in_array('db', $targets, true);
    $doFiles = in_array('files', $targets, true);
}

$rootsEnv = getenv('TIPI_BACKUP_ROOTS');
$roots = ($rootsEnv !== false && $rootsEnv !== '')
    ? array_filter(array_map('trim', explode(',', $rootsEnv)))
    : TipiBackup::DEFAULT_ROOTS;

try {
    $backup = new TipiBackup((string) $root);
    $manifest = $backup->run(['db' => $doDb, 'files' => $doFiles, 'roots' => $roots]);
    $deleted = $backup->applyRetention($retention);

    if (class_exists('logger', false)) {
        logger::addEvent(1, __FILE__, __LINE__, 'Backup wykonany: ' . json_encode([
            'label' => $manifest['label'] ?? null,
            'db_bytes' => $manifest['database']['bytes'] ?? null,
            'uploads_bytes' => $manifest['uploads']['bytes'] ?? null,
            'removed' => $deleted,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
} catch (Throwable $e) {
    if (class_exists('logger', false)) {
        logger::addEvent(3, __FILE__, __LINE__, 'Blad backupu: ' . $e->getMessage());
    }
}
