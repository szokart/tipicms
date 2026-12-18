<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Dostep tylko z CLI.\n";
    exit(1);
}

$root = dirname(__DIR__, 2);

$backupClass = $root . '/sky/core/backup.php';
if (!is_file($backupClass)) {
    fwrite(STDERR, "Brak sky/core/backup.php\n");
    exit(1);
}
require_once $backupClass;

function out(string $message): void
{
    fwrite(STDOUT, $message . PHP_EOL);
}

function err(string $message): void
{
    fwrite(STDERR, $message . PHP_EOL);
}

function usage(): void
{
    out('TIPIcms backup (2.7.3)');
    out('Uzycie: php sky/cli/backup.php <akcja> [opcje]');
    out('');
    out('Akcje:');
    out('  --run                utworz nowy backup (DB + uploady)');
    out('  --status             pokaz podsumowanie backupow');
    out('  --list               wypisz dostepne zestawy backupow');
    out('  --cleanup            zastosuj retencje (usun starsze niz --retention)');
    out('  --restore=<label>    przywroc zestaw (etykieta, sciezka albo "latest")');
    out('');
    out('Opcje:');
    out('  --dir=<path>         katalog backupow (domyslnie storage/backups)');
    out('  --retention=<N>      liczba zestawow do zachowania (domyslnie 7)');
    out('  --roots=media,files  katalogi uploadow do backupu (domyslnie media,files)');
    out('  --db-only            tylko baza danych');
    out('  --files-only         tylko uploady');
    out('  --dry-run            pokaz plan, bez zapisu/usuwania');
    out('  --yes                potwierdz operacje destrukcyjna (wymagane dla --restore)');
    out('  --help               ta pomoc');
    out('');
    out('Procedura restore (na KOPII, nie na produkcji):');
    out('  1. Wgraj kopie plikow projektu i pusta/aktualna baze z tym samym db.xml.');
    out('  2. php sky/cli/backup.php --list            # sprawdz dostepne zestawy');
    out('  3. php sky/cli/backup.php --restore=latest --dry-run');
    out('  4. php sky/cli/backup.php --restore=latest --yes');
    out('     (--db-only albo --files-only aby zawezic zakres)');
    out('  5. Zweryfikuj front i panel; restore nadpisuje dane biezacej instalacji.');
}

/**
 * @param array<int, string> $argv
 * @return array<string, mixed>
 */
function parseArgs(array $argv): array
{
    $options = [
        'run' => false,
        'status' => false,
        'list' => false,
        'cleanup' => false,
        'restore' => null,
        'dir' => null,
        'retention' => null,
        'roots' => null,
        'db-only' => false,
        'files-only' => false,
        'dry-run' => false,
        'yes' => false,
        'help' => false,
    ];

    foreach (array_slice($argv, 1) as $arg) {
        switch ($arg) {
            case '--run': $options['run'] = true; continue 2;
            case '--status': $options['status'] = true; continue 2;
            case '--list': $options['list'] = true; continue 2;
            case '--cleanup': $options['cleanup'] = true; continue 2;
            case '--db-only': $options['db-only'] = true; continue 2;
            case '--files-only': $options['files-only'] = true; continue 2;
            case '--dry-run': $options['dry-run'] = true; continue 2;
            case '--yes': $options['yes'] = true; continue 2;
            case '--help':
            case '-h': $options['help'] = true; continue 2;
        }

        if (str_starts_with($arg, '--') && str_contains($arg, '=')) {
            [$key, $value] = explode('=', substr($arg, 2), 2);
            if (array_key_exists($key, $options)) {
                $options[$key] = trim($value);
                continue;
            }
        }

        throw new InvalidArgumentException('Nieznana opcja: ' . $arg);
    }

    return $options;
}

/**
 * @param array<string, mixed> $options
 */
function resolveScope(array $options): array
{
    $db = true;
    $files = true;
    if ($options['db-only']) {
        $files = false;
    }
    if ($options['files-only']) {
        $db = false;
    }
    return ['db' => $db, 'files' => $files];
}

try {
    $options = parseArgs($argv);

    if ($options['help']) {
        usage();
        exit(0);
    }

    $actions = array_filter([
        $options['run'],
        $options['status'],
        $options['list'],
        $options['cleanup'],
        $options['restore'] !== null,
    ]);

    if (count($actions) === 0) {
        usage();
        exit(0);
    }
    if (count($actions) > 1) {
        err('Wybierz dokladnie jedna akcje (--run/--status/--list/--cleanup/--restore).');
        exit(1);
    }

    $backupDir = is_string($options['dir']) && $options['dir'] !== '' ? $options['dir'] : null;
    $backup = new TipiBackup($root, $backupDir);
    $scope = resolveScope($options);

    // --- STATUS ---
    if ($options['status']) {
        $status = $backup->status();
        out('Katalog:   ' . $status['dir']);
        out('Zestawy:   ' . $status['count']);
        out('Rozmiar:   ' . TipiBackup::formatBytes((int) $status['total_bytes']));
        out('Najnowszy: ' . ($status['latest'] ?? 'brak') . ($status['latest_at'] ? ' (' . $status['latest_at'] . ')' : ''));
        out('Wolne:     ' . TipiBackup::formatBytes($status['free_bytes'] !== null ? (int) $status['free_bytes'] : null));
        exit(0);
    }

    // --- LIST ---
    if ($options['list']) {
        $sets = $backup->listBackups();
        if ($sets === []) {
            out('Brak backupow w ' . $backup->getBackupDir());
            exit(0);
        }
        out(sprintf('%-17s %-10s %-4s %-8s %s', 'ETYKIETA', 'ROZMIAR', 'DB', 'UPLOADY', 'UTWORZONO'));
        foreach ($sets as $set) {
            out(sprintf(
                '%-17s %-10s %-4s %-8s %s',
                $set['label'],
                TipiBackup::formatBytes((int) $set['bytes']),
                $set['has_db'] ? 'tak' : '-',
                $set['has_uploads'] ? 'tak' : '-',
                $set['created_at'] ?? '?'
            ));
        }
        exit(0);
    }

    // --- CLEANUP ---
    if ($options['cleanup']) {
        $keep = is_string($options['retention']) && $options['retention'] !== ''
            ? (int) $options['retention']
            : TipiBackup::DEFAULT_RETENTION;
        $deleted = $backup->applyRetention($keep, (bool) $options['dry-run']);
        if ($deleted === []) {
            out('Retencja: nic do usuniecia (zachowuje ' . $keep . ').');
        } else {
            out(($options['dry-run'] ? '[dry-run] ' : '') . 'Usuniete zestawy (' . count($deleted) . '): ' . implode(', ', $deleted));
        }
        exit(0);
    }

    // --- RESTORE ---
    if ($options['restore'] !== null) {
        $label = (string) $options['restore'];
        if ($options['dry-run']) {
            $sets = $backup->listBackups();
            out('[dry-run] restore zestawu: ' . $label);
            out('[dry-run] zakres: ' . ($scope['db'] ? 'DB ' : '') . ($scope['files'] ? 'UPLOADY' : ''));
            out('[dry-run] dostepne: ' . (implode(', ', array_map(static fn ($s) => $s['label'], $sets)) ?: 'brak'));
            out('[dry-run] uruchom ponownie z --yes aby wykonac restore.');
            exit(0);
        }
        if (!$options['yes']) {
            err('Restore nadpisuje dane biezacej instalacji. Dodaj --yes aby potwierdzic.');
            err('Zalecane: uruchamiaj restore wylacznie na KOPII. Podglad: --restore=' . $label . ' --dry-run');
            exit(1);
        }

        out('Restore zestawu: ' . $label . ' ...');
        $result = $backup->restore($label, $scope);
        if (isset($result['database']) && is_array($result['database'])) {
            out('  DB: wykonano statementow = ' . ($result['database']['statements'] ?? '?'));
        }
        if (isset($result['uploads']) && is_array($result['uploads'])) {
            if (!empty($result['uploads']['skipped'])) {
                out('  Uploady: pominieto (' . ($result['uploads']['reason'] ?? '') . ')');
            } else {
                out('  Uploady: przywrocono plikow = ' . ($result['uploads']['files'] ?? '?'));
            }
        }
        out('Restore zakonczony.');
        exit(0);
    }

    // --- RUN ---
    if ($options['run']) {
        if ($options['dry-run']) {
            out('[dry-run] utworzylbym backup w ' . $backup->getBackupDir());
            out('[dry-run] zakres: ' . ($scope['db'] ? 'DB ' : '') . ($scope['files'] ? 'UPLOADY' : ''));
            exit(0);
        }

        $runOpts = ['db' => $scope['db'], 'files' => $scope['files']];
        if (is_string($options['roots']) && $options['roots'] !== '') {
            $runOpts['roots'] = array_filter(array_map('trim', explode(',', $options['roots'])));
        }

        out('Tworzenie backupu ...');
        $manifest = $backup->run($runOpts);
        out('  Etykieta: ' . ($manifest['label'] ?? '?'));
        if (isset($manifest['database']) && is_array($manifest['database'])) {
            out(sprintf(
                '  DB: %s tabel, %s rekordow, %s',
                $manifest['database']['tables'] ?? '?',
                $manifest['database']['rows'] ?? '?',
                TipiBackup::formatBytes((int) ($manifest['database']['bytes'] ?? 0))
            ));
        }
        if (isset($manifest['uploads']) && is_array($manifest['uploads'])) {
            if (!empty($manifest['uploads']['skipped'])) {
                out('  Uploady: pominieto (' . ($manifest['uploads']['reason'] ?? '') . ')');
            } else {
                out(sprintf(
                    '  Uploady: %s plikow, %s',
                    $manifest['uploads']['files'] ?? '?',
                    TipiBackup::formatBytes((int) ($manifest['uploads']['bytes'] ?? 0))
                ));
            }
        }

        if (is_string($options['retention']) && $options['retention'] !== '') {
            $deleted = $backup->applyRetention((int) $options['retention']);
            if ($deleted !== []) {
                out('  Retencja: usunieto ' . count($deleted) . ' starszych zestawow.');
            }
        }

        out('Backup zakonczony: ' . rtrim($backup->getBackupDir(), '/') . '/' . ($manifest['label'] ?? ''));
        exit(0);
    }

    usage();
    exit(0);
} catch (Throwable $e) {
    err('Blad: ' . $e->getMessage());
    exit(1);
}
