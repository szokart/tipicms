<?php

declare(strict_types=1);

/**
 * TipiBackup - wbudowany backup TIPIcms (2.7.3).
 *
 * Tworzy snapshot bazy (PDO -> SQL skompresowany gzip) oraz archiwum uploadow
 * (ZipArchive), stosuje retencje i pozwala przywrocic dane z wybranego zestawu.
 * Klasa jest portowalna: do wykonania backupu nie wymaga zewnetrznych binariow
 * (mysqldump/tar), dziala na samym PDO + rozszerzeniach zlib/zip.
 *
 * Uruchamiana z crona (sky/core/backup/run.php przez sky/cron.php) oraz z CLI
 * (sky/cli/backup.php).
 */
class TipiBackup
{
    public const DEFAULT_ROOTS = ['media', 'files'];
    public const DEFAULT_RETENTION = 7;

    private string $root;
    private string $backupDir;

    /** @var array<string, mixed> */
    private array $dbConfig = [];

    public function __construct(string $root, ?string $backupDir = null)
    {
        $this->root = rtrim(str_replace('\\', '/', $root), '/') . '/';
        $this->backupDir = ($backupDir !== null && $backupDir !== '')
            ? rtrim(str_replace('\\', '/', $backupDir), '/')
            : $this->root . 'storage/backups';
    }

    public function getBackupDir(): string
    {
        return $this->backupDir;
    }

    // ---------------------------------------------------------------------
    // Konfiguracja / polaczenie
    // ---------------------------------------------------------------------

    /** @return array<string, mixed> */
    private function dbConfig(): array
    {
        if ($this->dbConfig !== []) {
            return $this->dbConfig;
        }

        $path = $this->root . 'sky/core/xml/db.xml';
        if (!is_file($path)) {
            throw new RuntimeException('Brak pliku konfiguracji DB: ' . $path);
        }

        $xml = @simplexml_load_file($path);
        if ($xml === false || !isset($xml->db)) {
            throw new RuntimeException('Niepoprawny plik sky/core/xml/db.xml');
        }

        $this->dbConfig = [
            'host' => trim((string) ($xml->db->host ?? '')),
            'dbname' => trim((string) ($xml->db->dbname ?? '')),
            'username' => trim((string) ($xml->db->username ?? '')),
            'password' => (string) ($xml->db->password ?? ''),
            'port' => isset($xml->db->port) ? (int) $xml->db->port : 3306,
        ];

        return $this->dbConfig;
    }

    private function pdo(): PDO
    {
        $c = $this->dbConfig();
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $c['host'],
            (int) $c['port'],
            $c['dbname']
        );

        return new PDO($dsn, (string) $c['username'], (string) $c['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    // ---------------------------------------------------------------------
    // Backup
    // ---------------------------------------------------------------------

    /**
     * @param array{db?: bool, files?: bool, roots?: array<int, string>} $opts
     * @return array<string, mixed> manifest
     */
    public function run(array $opts = []): array
    {
        $doDb = $opts['db'] ?? true;
        $doFiles = $opts['files'] ?? true;
        $roots = $opts['roots'] ?? self::DEFAULT_ROOTS;

        $label = date('Ymd-His');
        $setDir = $this->backupDir . '/' . $label;

        $this->ensureDir($this->backupDir);
        $this->harden($this->backupDir);
        $this->ensureDir($setDir);

        $manifest = [
            'schema' => 1,
            'label' => $label,
            'created_at' => date('c'),
            'tipicms_version' => defined('TIPI_VERSION') ? TIPI_VERSION : null,
            'php' => PHP_VERSION,
            'database' => null,
            'uploads' => null,
        ];

        if ($doDb) {
            $manifest['database'] = $this->dumpDatabase($setDir . '/database.sql.gz');
        }

        if ($doFiles) {
            $manifest['uploads'] = $this->archiveUploads($roots, $setDir . '/uploads.zip');
        }

        file_put_contents(
            $setDir . '/manifest.json',
            (string) json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );

        return $manifest;
    }

    /** @return array<string, mixed> */
    private function dumpDatabase(string $targetGz): array
    {
        $pdo = $this->pdo();
        $config = $this->dbConfig();

        $gz = gzopen($targetGz, 'wb9');
        if ($gz === false) {
            throw new RuntimeException('Nie mozna utworzyc pliku dumpu: ' . $targetGz);
        }

        gzwrite($gz, "SET NAMES utf8mb4;\n");
        gzwrite($gz, "SET FOREIGN_KEY_CHECKS=0;\n");
        gzwrite($gz, "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");

        $tables = [];
        $stmt = $pdo->query('SHOW TABLES');
        while (($r = $stmt->fetch(PDO::FETCH_NUM)) !== false) {
            $tables[] = (string) $r[0];
        }

        $rowTotal = 0;
        foreach ($tables as $table) {
            if (strpos($table, '`') !== false) {
                continue; // odrzuc nietypowe nazwy tabel
            }

            $create = $pdo->query('SHOW CREATE TABLE `' . $table . '`')->fetch(PDO::FETCH_NUM);
            gzwrite($gz, "\nDROP TABLE IF EXISTS `{$table}`;\n");
            gzwrite($gz, ((string) $create[1]) . ";\n");

            $data = $pdo->query('SELECT * FROM `' . $table . '`');
            while (($row = $data->fetch(PDO::FETCH_ASSOC)) !== false) {
                $cols = '`' . implode('`,`', array_keys($row)) . '`';
                $vals = [];
                foreach ($row as $value) {
                    $vals[] = ($value === null) ? 'NULL' : $pdo->quote((string) $value);
                }
                gzwrite($gz, "INSERT INTO `{$table}` ({$cols}) VALUES (" . implode(',', $vals) . ");\n");
                $rowTotal++;
            }
        }

        gzwrite($gz, "\nSET FOREIGN_KEY_CHECKS=1;\n");
        gzclose($gz);

        return [
            'file' => basename($targetGz),
            'dbname' => $config['dbname'],
            'tables' => count($tables),
            'rows' => $rowTotal,
            'bytes' => (int) filesize($targetGz),
            'sha256' => hash_file('sha256', $targetGz),
        ];
    }

    /**
     * @param array<int, string> $roots
     * @return array<string, mixed>
     */
    private function archiveUploads(array $roots, string $targetZip): array
    {
        if (!class_exists('ZipArchive')) {
            return ['skipped' => true, 'reason' => 'Brak rozszerzenia ZipArchive', 'file' => null];
        }

        $zip = new ZipArchive();
        if ($zip->open($targetZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Nie mozna utworzyc archiwum: ' . $targetZip);
        }

        $count = 0;
        $included = [];
        foreach ($roots as $rel) {
            $rel = trim(str_replace('\\', '/', $rel), '/');
            if ($rel === '' || strpos($rel, '..') !== false) {
                continue;
            }

            $abs = $this->root . $rel;
            if (!is_dir($abs)) {
                continue;
            }

            $included[] = $rel;
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($abs, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::LEAVES_ONLY
            );
            foreach ($iterator as $file) {
                if (!$file->isFile()) {
                    continue;
                }
                $localPath = $rel . '/' . str_replace('\\', '/', substr($file->getPathname(), strlen($abs) + 1));
                $zip->addFile($file->getPathname(), $localPath);
                $count++;
            }
        }

        $zip->close();

        return [
            'file' => basename($targetZip),
            'roots' => $included,
            'files' => $count,
            'bytes' => is_file($targetZip) ? (int) filesize($targetZip) : 0,
            'sha256' => is_file($targetZip) ? hash_file('sha256', $targetZip) : null,
        ];
    }

    // ---------------------------------------------------------------------
    // Listowanie / status / retencja
    // ---------------------------------------------------------------------

    /** @return array<int, array<string, mixed>> newest first */
    public function listBackups(): array
    {
        if (!is_dir($this->backupDir)) {
            return [];
        }

        $sets = [];
        foreach ((array) scandir($this->backupDir) as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $dir = $this->backupDir . '/' . $entry;
            if (!is_dir($dir) || preg_match('/^\d{8}-\d{6}$/', (string) $entry) !== 1) {
                continue;
            }

            $manifestFile = $dir . '/manifest.json';
            $manifest = is_file($manifestFile)
                ? json_decode((string) file_get_contents($manifestFile), true)
                : null;

            $sets[] = [
                'label' => (string) $entry,
                'path' => $dir,
                'created_at' => is_array($manifest) ? ($manifest['created_at'] ?? null) : null,
                'bytes' => $this->dirSize($dir),
                'has_db' => is_file($dir . '/database.sql.gz'),
                'has_uploads' => is_file($dir . '/uploads.zip'),
                'manifest' => $manifest,
            ];
        }

        usort($sets, static fn (array $a, array $b): int => strcmp((string) $b['label'], (string) $a['label']));

        return $sets;
    }

    /** @return array<string, mixed> */
    public function status(): array
    {
        $sets = $this->listBackups();
        $total = 0;
        foreach ($sets as $set) {
            $total += (int) $set['bytes'];
        }

        return [
            'dir' => $this->backupDir,
            'count' => count($sets),
            'total_bytes' => $total,
            'latest' => $sets[0]['label'] ?? null,
            'latest_at' => $sets[0]['created_at'] ?? null,
            'free_bytes' => is_dir($this->backupDir) ? @disk_free_space($this->backupDir) : null,
        ];
    }

    /**
     * Zostawia $keep najnowszych zestawow, usuwa starsze.
     * @return array<int, string> usuniete etykiety
     */
    public function applyRetention(int $keep, bool $dryRun = false): array
    {
        $keep = max(0, $keep);
        $sets = $this->listBackups();
        $obsolete = array_slice($sets, $keep);

        $deleted = [];
        foreach ($obsolete as $set) {
            $deleted[] = (string) $set['label'];
            if (!$dryRun) {
                $this->removeDir((string) $set['path']);
            }
        }

        return $deleted;
    }

    // ---------------------------------------------------------------------
    // Restore
    // ---------------------------------------------------------------------

    /**
     * @param array{db?: bool, files?: bool} $opts
     * @return array<string, mixed>
     */
    public function restore(string $label, array $opts = []): array
    {
        $doDb = $opts['db'] ?? true;
        $doFiles = $opts['files'] ?? true;
        $dir = $this->resolveSet($label);

        $result = ['label' => basename($dir), 'database' => null, 'uploads' => null];

        if ($doDb) {
            $dump = $dir . '/database.sql.gz';
            if (!is_file($dump)) {
                throw new RuntimeException('Brak dumpu bazy w zestawie: ' . $dump);
            }
            $result['database'] = $this->restoreDatabase($dump);
        }

        if ($doFiles) {
            $archive = $dir . '/uploads.zip';
            $result['uploads'] = is_file($archive)
                ? $this->restoreUploads($archive)
                : ['skipped' => true, 'reason' => 'Brak uploads.zip'];
        }

        return $result;
    }

    /**
     * Waliduje zestaw i zwraca plan restore bez zapisu do DB ani systemu plikow.
     * @return array<string, mixed>
     */
    public function planRestore(string $label): array
    {
        $dir = $this->resolveSet($label);
        $manifestFile = $dir . '/manifest.json';
        if (!is_file($manifestFile)) {
            throw new RuntimeException('Brak manifestu backupu: ' . $manifestFile);
        }

        $manifest = json_decode((string) file_get_contents($manifestFile), true);
        if (!is_array($manifest) || (int) ($manifest['schema'] ?? 0) !== 1) {
            throw new RuntimeException('Niepoprawny manifest backupu: ' . $manifestFile);
        }

        $artifacts = [];
        foreach (['database' => 'database.sql.gz', 'uploads' => 'uploads.zip'] as $type => $filename) {
            $path = $dir . '/' . $filename;
            if (!is_file($path)) {
                $artifacts[$type] = [
                    'present' => false,
                    'valid' => !is_array($manifest[$type] ?? null),
                ];
                continue;
            }
            $expected = $manifest[$type]['sha256'] ?? null;
            $actual = hash_file('sha256', $path);
            $artifacts[$type] = [
                'present' => true,
                'bytes' => (int) filesize($path),
                'sha256' => $actual,
                'valid' => $expected === null || hash_equals((string) $expected, (string) $actual),
            ];
        }

        return [
            'label' => basename($dir),
            'manifest' => $manifest,
            'artifacts' => $artifacts,
            'restorable' => !in_array(false, array_column($artifacts, 'valid'), true),
        ];
    }

    private function resolveSet(string $label): string
    {
        if ($label === 'latest') {
            $sets = $this->listBackups();
            if ($sets === []) {
                throw new RuntimeException('Brak backupow do przywrocenia');
            }
            return (string) $sets[0]['path'];
        }

        if (is_dir($label)) {
            return rtrim(str_replace('\\', '/', $label), '/');
        }

        $candidate = $this->backupDir . '/' . basename($label);
        if (is_dir($candidate)) {
            return $candidate;
        }

        throw new RuntimeException('Nie znaleziono backupu: ' . $label);
    }

    /**
     * Wykonuje statementy z gzipowanego dumpu strumieniowo (bez ladowania calego
     * pliku do pamieci), rozdzielajac po srednikach z poszanowaniem stringow.
     * @return array<string, mixed>
     */
    private function restoreDatabase(string $dumpGz): array
    {
        $pdo = $this->pdo();
        $gz = gzopen($dumpGz, 'rb');
        if ($gz === false) {
            throw new RuntimeException('Nie mozna otworzyc dumpu: ' . $dumpGz);
        }

        $statement = '';
        $inString = false;
        $escaped = false;
        $executed = 0;

        while (!gzeof($gz)) {
            $chunk = (string) gzread($gz, 65536);
            $length = strlen($chunk);
            for ($i = 0; $i < $length; $i++) {
                $ch = $chunk[$i];
                $statement .= $ch;

                if ($escaped) {
                    $escaped = false;
                    continue;
                }
                if ($ch === '\\') {
                    if ($inString) {
                        $escaped = true;
                    }
                    continue;
                }
                if ($ch === "'") {
                    $inString = !$inString;
                    continue;
                }
                if ($ch === ';' && !$inString) {
                    $sql = trim($statement);
                    $statement = '';
                    if ($sql === '' || $sql === ';') {
                        continue;
                    }
                    $pdo->exec(rtrim($sql, "; \n\r\t"));
                    $executed++;
                }
            }
        }
        gzclose($gz);

        $tail = trim($statement);
        if ($tail !== '' && $tail !== ';') {
            $pdo->exec(rtrim($tail, "; \n\r\t"));
            $executed++;
        }

        return ['file' => basename($dumpGz), 'statements' => $executed];
    }

    /** @return array<string, mixed> */
    private function restoreUploads(string $archive): array
    {
        if (!class_exists('ZipArchive')) {
            return ['skipped' => true, 'reason' => 'Brak rozszerzenia ZipArchive'];
        }

        $zip = new ZipArchive();
        if ($zip->open($archive) !== true) {
            throw new RuntimeException('Nie mozna otworzyc archiwum: ' . $archive);
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if (str_contains($name, '..') || preg_match('~^([A-Za-z]:|/|\\\\)~', $name) === 1) {
                $zip->close();
                throw new RuntimeException('Niebezpieczna sciezka w archiwum: ' . $name);
            }
        }

        $count = $zip->numFiles;
        if (!$zip->extractTo($this->root)) {
            $zip->close();
            throw new RuntimeException('Rozpakowanie archiwum nie powiodlo sie');
        }
        $zip->close();

        return ['files' => $count];
    }

    // ---------------------------------------------------------------------
    // Helpery
    // ---------------------------------------------------------------------

    private function ensureDir(string $dir): void
    {
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Nie mozna utworzyc katalogu: ' . $dir);
        }
    }

    private function harden(string $dir): void
    {
        $htaccess = $dir . '/.htaccess';
        if (!is_file($htaccess)) {
            @file_put_contents(
                $htaccess,
                "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n"
                . "<IfModule !mod_authz_core.c>\n    Deny from all\n</IfModule>\n"
            );
        }
        $index = $dir . '/index.html';
        if (!is_file($index)) {
            @file_put_contents($index, '');
        }
    }

    private function dirSize(string $dir): int
    {
        if (!is_dir($dir)) {
            return 0;
        }
        $size = 0;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $size += (int) $file->getSize();
            }
        }
        return $size;
    }

    private function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $file) {
            if ($file->isDir()) {
                @rmdir($file->getPathname());
            } else {
                @unlink($file->getPathname());
            }
        }
        @rmdir($dir);
    }

    public static function formatBytes(?int $bytes): string
    {
        if ($bytes === null) {
            return 'n/d';
        }
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $value = (float) $bytes;
        $i = 0;
        while ($value >= 1024 && $i < count($units) - 1) {
            $value /= 1024;
            $i++;
        }
        return sprintf('%.1f %s', $value, $units[$i]);
    }
}
