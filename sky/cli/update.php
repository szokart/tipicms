<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Dostep tylko z CLI.\n";
    exit(1);
}

$root = dirname(__DIR__, 2);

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
    out('TIPIcms updater');
    out('Uzycie: php sky/cli/update.php [opcje]');
    out('  --source=<dir>            katalog z rozpakowanym patchem core');
    out('  --migrate                 wykonaj brakujace migracje z sky/core/migrations');
    out('  --bootstrap-up-to=<ver>   oznacz migracje historyczne jako juz wdrozone');
    out('  --migrate-status          dolacz opcjonalna migracje 0009_status_to_tinyint');
    out('  --clear-cache             wyczysc katalogi cache/ i tmp/');
    out('  --backup-dir=<dir>        katalog na backup plikow przed podmiana');
    out('  --db-backup-file=<path>   istniejacy dump DB wymagany dla migracji z @backup-required');
    out('  --from=<version>          wersja zrodlowa do raportu');
    out('  --to=<version>            wersja docelowa do raportu');
    out('  --dry-run                 tylko plan, bez zapisu');
    out('  --yes                     potwierdz wykonanie operacji zapisu');
    out('  --help                    pokaz pomoc');
}

function parseArgs(array $argv): array
{
    $options = [
        'source' => null,
        'migrate' => false,
        'bootstrap-up-to' => null,
        'migrate-status' => false,
        'clear-cache' => false,
        'backup-dir' => null,
        'db-backup-file' => null,
        'from' => null,
        'to' => null,
        'dry-run' => false,
        'yes' => false,
        'help' => false,
    ];

    foreach (array_slice($argv, 1) as $arg) {
        if ($arg === '--migrate') {
            $options['migrate'] = true;
            continue;
        }
        if ($arg === '--migrate-status') {
            $options['migrate-status'] = true;
            continue;
        }
        if ($arg === '--clear-cache') {
            $options['clear-cache'] = true;
            continue;
        }
        if ($arg === '--dry-run') {
            $options['dry-run'] = true;
            continue;
        }
        if ($arg === '--yes') {
            $options['yes'] = true;
            continue;
        }
        if ($arg === '--help' || $arg === '-h') {
            $options['help'] = true;
            continue;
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

function getReleaseProfile(string $targetVersion): array
{
    $profiles = [
        '2.4.3' => [
            'auto_migrate' => true,
        ],
    ];

    return $profiles[$targetVersion] ?? ['auto_migrate' => false];
}

function getOptionalMigrationFlags(): array
{
    return [
        '0009_status_to_tinyint' => 'migrate-status',
    ];
}

function collectBootstrapPlan(string $root, string $targetVersion): array
{
    $plan = [];
    $optionalMigrations = getOptionalMigrationFlags();

    foreach (getMigrationFiles($root) as $file) {
        $sql = (string) file_get_contents($file);
        $name = basename($file, '.sql');
        $version = extractMigrationVersion($sql, '0.0.0');

        if (isset($optionalMigrations[$name])) {
            continue;
        }

        if (version_compare($version, $targetVersion, '<=')) {
            $plan[] = [
                'name' => $name,
                'version' => $version,
            ];
        }
    }

    return $plan;
}

function createMigrationTable(PDO $pdo): void
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `cms_migrations` ("
        . "`migration` VARCHAR(191) NOT NULL, "
        . "`applied_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, "
        . "`tipicms_version` VARCHAR(20) NULL, "
        . "PRIMARY KEY (`migration`)"
        . ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

function bootstrapMigrations(PDO $pdo, array $plan, bool $dryRun): array
{
    if ($plan === []) {
        return [];
    }

    if ($dryRun) {
        return array_map(static fn (array $item): string => $item['name'], $plan);
    }

    createMigrationTable($pdo);
    $insert = $pdo->prepare(
        'INSERT INTO `cms_migrations` (`migration`, `applied_at`, `tipicms_version`) '
        . 'VALUES (:migration, NOW(), :version) '
        . 'ON DUPLICATE KEY UPDATE `applied_at` = `applied_at`, `tipicms_version` = COALESCE(`tipicms_version`, VALUES(`tipicms_version`))'
    );

    $registered = [];
    foreach ($plan as $item) {
        $insert->execute([
            ':migration' => $item['name'],
            ':version' => $item['version'],
        ]);
        $registered[] = $item['name'];
    }

    return $registered;
}

function excludePlannedBootstrapMigrations(array $pending, array $bootstrapped): array
{
    if ($bootstrapped === []) {
        return $pending;
    }

    $exclude = array_fill_keys($bootstrapped, true);
    $filtered = [];
    foreach ($pending as $file) {
        $name = basename($file, '.sql');
        if (isset($exclude[$name])) {
            continue;
        }
        $filtered[] = $file;
    }

    return $filtered;
}

function normalizePath(string $path, string $root): string
{
    if ($path === '') {
        return $path;
    }

    if (preg_match('~^[A-Za-z]:[\\\\/]~', $path) === 1 || str_starts_with($path, '/') || str_starts_with($path, '\\')) {
        return str_replace('\\', '/', $path);
    }

    return str_replace('\\', '/', $root . '/' . $path);
}

function ensureDirectory(string $path): void
{
    if (is_dir($path)) {
        return;
    }

    if (!mkdir($path, 0775, true) && !is_dir($path)) {
        throw new RuntimeException('Nie udalo sie utworzyc katalogu: ' . $path);
    }
}

function loadVersion(string $root): string
{
    $path = $root . '/VERSION';
    if (!is_file($path)) {
        return 'unknown';
    }

    $value = trim((string) file_get_contents($path));
    return $value !== '' ? $value : 'unknown';
}

function loadDbConfig(string $root): array
{
    $dbConfigPath = $root . '/sky/core/xml/db.xml';
    if (!is_file($dbConfigPath)) {
        throw new RuntimeException('Brak pliku sky/core/xml/db.xml');
    }

    $xml = @simplexml_load_file($dbConfigPath);
    if ($xml === false || !isset($xml->db)) {
        throw new RuntimeException('Niepoprawny plik sky/core/xml/db.xml');
    }

    return [
        'host' => trim((string) ($xml->db->host ?? '')),
        'dbname' => trim((string) ($xml->db->dbname ?? '')),
        'username' => trim((string) ($xml->db->username ?? '')),
        'password' => (string) ($xml->db->password ?? ''),
    ];
}

function connectPdo(array $db): PDO
{
    return new PDO(
        'mysql:host=' . $db['host'] . ';dbname=' . $db['dbname'] . ';charset=utf8mb4',
        $db['username'],
        $db['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            \Pdo\Mysql::ATTR_USE_BUFFERED_QUERY => true,
        ]
    );
}

function migrationTableExists(PDO $pdo): bool
{
    $stmt = $pdo->prepare('SHOW TABLES LIKE :table');
    $stmt->execute([':table' => 'cms_migrations']);
    return (bool) $stmt->fetch();
}

function getAppliedMigrations(PDO $pdo): array
{
    if (!migrationTableExists($pdo)) {
        return [];
    }

    $stmt = $pdo->query('SELECT `migration` FROM `cms_migrations`');
    $applied = [];
    while ($row = $stmt->fetch()) {
        $applied[] = (string) $row['migration'];
    }
    return $applied;
}

function getMigrationFiles(string $root): array
{
    $dir = $root . '/sky/core/migrations';
    if (!is_dir($dir)) {
        return [];
    }

    $files = glob($dir . '/*.sql');
    if ($files === false) {
        return [];
    }

    sort($files, SORT_STRING);
    return $files;
}

function splitSqlStatements(string $sql): array
{
    $statements = [];
    $current = '';
    $length = strlen($sql);
    $inSingle = false;
    $inDouble = false;

    for ($i = 0; $i < $length; $i++) {
        $char = $sql[$i];
        $next = $i + 1 < $length ? $sql[$i + 1] : '';

        if (!$inSingle && !$inDouble && $char === '-' && $next === '-') {
            while ($i < $length && $sql[$i] !== "\n") {
                $i++;
            }
            continue;
        }

        if (!$inSingle && !$inDouble && $char === '#') {
            while ($i < $length && $sql[$i] !== "\n") {
                $i++;
            }
            continue;
        }

        if ($char === "'" && !$inDouble) {
            $escaped = $i > 0 && $sql[$i - 1] === '\\';
            if (!$escaped) {
                $inSingle = !$inSingle;
            }
        } elseif ($char === '"' && !$inSingle) {
            $escaped = $i > 0 && $sql[$i - 1] === '\\';
            if (!$escaped) {
                $inDouble = !$inDouble;
            }
        }

        if ($char === ';' && !$inSingle && !$inDouble) {
            $trimmed = trim($current);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $current = '';
            continue;
        }

        $current .= $char;
    }

    $trimmed = trim($current);
    if ($trimmed !== '') {
        $statements[] = $trimmed;
    }

    return $statements;
}

function extractMigrationVersion(string $sql, string $fallback): string
{
    if (preg_match('/^--\s*Version:\s*([0-9A-Za-z.+-]+)/mi', $sql, $match) === 1) {
        return trim($match[1]);
    }

    return $fallback;
}

function pendingMigrations(string $root, PDO $pdo): array
{
    $files = getMigrationFiles($root);
    $applied = getAppliedMigrations($pdo);
    $pending = [];

    foreach ($files as $file) {
        $name = basename($file, '.sql');
        if (!in_array($name, $applied, true)) {
            $pending[] = $file;
        }
    }

    return $pending;
}

function filterPendingMigrations(array $pending, array $options): array
{
    $flaggedMigrations = getOptionalMigrationFlags();

    $filtered = [];
    foreach ($pending as $file) {
        $name = basename($file, '.sql');
        $requiredFlag = $flaggedMigrations[$name] ?? null;
        if ($requiredFlag !== null && empty($options[$requiredFlag])) {
            continue;
        }

        $filtered[] = $file;
    }

    return $filtered;
}

function hasBackupRequiredMigration(array $migrationFiles): bool
{
    foreach ($migrationFiles as $file) {
        $content = (string) file_get_contents($file);
        if (stripos($content, '@backup-required') !== false) {
            return true;
        }
    }

    return false;
}

function requireDbBackupIfNeeded(array $pending, ?string $dbBackupFile): void
{
    if (!hasBackupRequiredMigration($pending)) {
        return;
    }

    if ($dbBackupFile === null || $dbBackupFile === '') {
        throw new RuntimeException('Pending migracje maja znacznik @backup-required. Podaj --db-backup-file=<sciezka-do-dumpa>.');
    }

    if (!is_file($dbBackupFile)) {
        throw new RuntimeException('Plik dumpa DB nie istnieje: ' . $dbBackupFile);
    }
}

function migrationHasImplicitCommit(array $statements): bool
{
    foreach ($statements as $statement) {
        $normalized = strtoupper(ltrim($statement));
        if (
            str_starts_with($normalized, 'ALTER ') ||
            str_starts_with($normalized, 'CREATE ') ||
            str_starts_with($normalized, 'DROP ') ||
            str_starts_with($normalized, 'RENAME ') ||
            str_starts_with($normalized, 'TRUNCATE ') ||
            str_starts_with($normalized, 'LOCK ') ||
            str_starts_with($normalized, 'UNLOCK ')
        ) {
            return true;
        }
    }

    return false;
}

function isAdditiveDdlStatement(string $statement): bool
{
    $normalized = strtoupper(ltrim($statement));

    return str_starts_with($normalized, 'ALTER TABLE ')
        || str_starts_with($normalized, 'CREATE INDEX ')
        || str_starts_with($normalized, 'CREATE UNIQUE INDEX ');
}

function isIgnorableAdditiveDdlError(Throwable $e, string $statement): bool
{
    if (!isAdditiveDdlStatement($statement)) {
        return false;
    }

    if ($e instanceof PDOException && isset($e->errorInfo[1])) {
        $driverCode = (int) $e->errorInfo[1];
        if (in_array($driverCode, [1050, 1060, 1061, 1146], true)) {
            return true;
        }
    }

    $message = strtoupper($e->getMessage());
    return str_contains($message, 'ALREADY EXISTS')
        || str_contains($message, 'DUPLICATE COLUMN NAME')
        || str_contains($message, 'DUPLICATE KEY NAME')
        || str_contains($message, 'BASE TABLE OR VIEW NOT FOUND')
        || str_contains($message, "DOESN'T EXIST");
}

/**
 * Executes a migration statement and always consumes its result sets.
 *
 * MySQL EXECUTE may return a result set (for example from a dynamically
 * prepared SELECT). Leaving it open blocks the next statement with error 2014.
 */
function executeMigrationStatement(PDO $pdo, string $statement): void
{
    $result = $pdo->query($statement);
    if (!$result instanceof PDOStatement) {
        return;
    }

    try {
        do {
            if ($result->columnCount() > 0) {
                $result->fetchAll();
            }
        } while ($result->nextRowset());
    } finally {
        $result->closeCursor();
    }
}

function runMigrations(PDO $pdo, array $files, string $targetVersion, bool $dryRun): array
{
    $applied = [];
    foreach ($files as $file) {
        $name = basename($file, '.sql');
        $sql = (string) file_get_contents($file);
        $statements = splitSqlStatements($sql);
        $version = extractMigrationVersion($sql, $targetVersion);
        $useTransaction = !migrationHasImplicitCommit($statements);

        if ($dryRun) {
            $applied[] = 'DRY ' . $name;
            continue;
        }

        try {
            if ($useTransaction) {
                $pdo->beginTransaction();
            }

            foreach ($statements as $statement) {
                try {
                    executeMigrationStatement($pdo, $statement);
                } catch (Throwable $e) {
                    if (!$useTransaction && isIgnorableAdditiveDdlError($e, $statement)) {
                        continue;
                    }

                    throw $e;
                }
            }

            if ($name !== '0001_create_migrations_table' && migrationTableExists($pdo)) {
                $insert = $pdo->prepare('INSERT INTO `cms_migrations` (`migration`, `applied_at`, `tipicms_version`) VALUES (:migration, NOW(), :version) ON DUPLICATE KEY UPDATE `applied_at` = `applied_at`');
                $insert->execute([
                    ':migration' => $name,
                    ':version' => $version,
                ]);
            }

            if ($useTransaction && $pdo->inTransaction()) {
                $pdo->commit();
            }
            $applied[] = $name;
        } catch (Throwable $e) {
            if ($useTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw new RuntimeException('Migracja ' . $name . ' nie powiodla sie: ' . $e->getMessage(), 0, $e);
        }
    }

    return $applied;
}

function allowedCorePaths(): array
{
    return [
        'VERSION',
        'index.php',
        'install.php',
        'sky/',
        'src/',
        'tipi/core/',
        'tipiadmin/panel/',
        'tipiadmin/sky/',
        'tipiadmin/tipi/core/',
        'legacy/',
        'design/tipi/',
    ];
}

function isAllowedCorePath(string $relativePath): bool
{
    $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
    foreach (allowedCorePaths() as $allowed) {
        if (str_ends_with($allowed, '/')) {
            if (str_starts_with($relativePath, $allowed)) {
                return true;
            }
            continue;
        }

        if ($relativePath === $allowed) {
            return true;
        }
    }

    return false;
}

function collectSourceFiles(string $source): array
{
    if (!is_dir($source)) {
        throw new RuntimeException('Katalog source nie istnieje: ' . $source);
    }

    $base = rtrim(str_replace('\\', '/', realpath($source) ?: $source), '/');
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS)
    );

    $files = [];
    foreach ($iterator as $fileInfo) {
        if (!$fileInfo->isFile()) {
            continue;
        }

        $fullPath = str_replace('\\', '/', $fileInfo->getPathname());
        $relative = ltrim(substr($fullPath, strlen($base)), '/');
        if (!isAllowedCorePath($relative)) {
            continue;
        }

        $files[$relative] = $fullPath;
    }

    ksort($files, SORT_STRING);
    return $files;
}

function backupFiles(array $relativePaths, string $root, string $backupDir, bool $dryRun): array
{
    $backedUp = [];
    foreach ($relativePaths as $relativePath) {
        $source = $root . '/' . $relativePath;
        if (!is_file($source)) {
            continue;
        }

        $destination = $backupDir . '/' . $relativePath;
        $backedUp[] = $relativePath;
        if ($dryRun) {
            continue;
        }

        ensureDirectory(dirname($destination));
        if (!copy($source, $destination)) {
            throw new RuntimeException('Nie udalo sie wykonac backupu pliku: ' . $relativePath);
        }
    }

    return $backedUp;
}

function copySourceFiles(array $files, string $root, bool $dryRun): array
{
    $copied = [];
    foreach ($files as $relative => $sourcePath) {
        $destination = $root . '/' . $relative;
        $copied[] = $relative;
        if ($dryRun) {
            continue;
        }

        ensureDirectory(dirname($destination));
        if (!copy($sourcePath, $destination)) {
            throw new RuntimeException('Nie udalo sie skopiowac pliku: ' . $relative);
        }
    }

    return $copied;
}

function clearDirectoryContents(string $directory, bool $dryRun): int
{
    if (!is_dir($directory)) {
        return 0;
    }

    $count = 0;
    $items = new FilesystemIterator($directory, FilesystemIterator::SKIP_DOTS);
    foreach ($items as $item) {
        $count++;
        if ($dryRun) {
            continue;
        }

        if ($item->isDir() && !$item->isLink()) {
            deleteTree($item->getPathname());
        } else {
            if (!unlink($item->getPathname())) {
                throw new RuntimeException('Nie udalo sie usunac pliku: ' . $item->getPathname());
            }
        }
    }

    return $count;
}

function deleteTree(string $directory): void
{
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($iterator as $item) {
        if ($item->isDir() && !$item->isLink()) {
            if (!rmdir($item->getPathname())) {
                throw new RuntimeException('Nie udalo sie usunac katalogu: ' . $item->getPathname());
            }
        } else {
            if (!unlink($item->getPathname())) {
                throw new RuntimeException('Nie udalo sie usunac pliku: ' . $item->getPathname());
            }
        }
    }

    if (!rmdir($directory)) {
        throw new RuntimeException('Nie udalo sie usunac katalogu: ' . $directory);
    }
}

try {
    $options = parseArgs($argv);
    if ($options['help']) {
        usage();
        exit(0);
    }

    $currentVersion = loadVersion($root);
    $fromVersion = $options['from'] ?: $currentVersion;
    $toVersion = $options['to'] ?: $currentVersion;
    $releaseProfile = getReleaseProfile($toVersion);
    $bootstrapVersion = is_string($options['bootstrap-up-to']) ? trim($options['bootstrap-up-to']) : null;
    if ($options['migrate-status']) {
        $options['migrate'] = true;
    }
    if (!empty($releaseProfile['auto_migrate'])) {
        $options['migrate'] = true;
    }

    if (!$options['migrate'] && !$options['clear-cache'] && $bootstrapVersion === null && ($options['source'] === null || $options['source'] === '')) {
        usage();
        throw new RuntimeException('Brak akcji do wykonania. Uzyj --source, --migrate lub --clear-cache.');
    }

    $dryRun = (bool) $options['dry-run'];
    $needsWrite = $options['migrate'] || $options['clear-cache'] || $bootstrapVersion !== null || ($options['source'] !== null && $options['source'] !== '');
    if ($needsWrite && !$dryRun && !$options['yes']) {
        throw new RuntimeException('Operacja zapisuje dane. Dodaj --yes albo uruchom najpierw z --dry-run.');
    }

    $backupDir = $options['backup-dir'];
    if ($backupDir === null || $backupDir === '') {
        $backupDir = $root . '/storage/update-backups/' . date('Ymd_His');
    } else {
        $backupDir = normalizePath($backupDir, $root);
    }

    $sourceFiles = [];
    if ($options['source'] !== null && $options['source'] !== '') {
        $sourceDir = normalizePath((string) $options['source'], $root);
        $sourceFiles = collectSourceFiles($sourceDir);
        if ($sourceFiles === []) {
            throw new RuntimeException('Nie znaleziono zadnych plikow core do podmiany w source.');
        }
    }

    $db = null;
    $pdo = null;
    $pending = [];
    $bootstrapped = [];
    $bootstrapPlan = [];
    if ($options['migrate'] || $bootstrapVersion !== null) {
        $db = loadDbConfig($root);
        $pdo = connectPdo($db);
        if ($bootstrapVersion !== null && $bootstrapVersion !== '') {
            $bootstrapPlan = collectBootstrapPlan($root, $bootstrapVersion);
            $bootstrapped = bootstrapMigrations($pdo, $bootstrapPlan, $dryRun);
        }
    }

    if ($options['migrate'] && $pdo instanceof PDO) {
        $pending = pendingMigrations($root, $pdo);
        $pending = excludePlannedBootstrapMigrations($pending, $bootstrapped);
        $pending = filterPendingMigrations($pending, $options);
        if (!$dryRun) {
            $dbBackupFile = $options['db-backup-file'];
            if (is_string($dbBackupFile) && $dbBackupFile !== '') {
                $dbBackupFile = normalizePath($dbBackupFile, $root);
            }
            requireDbBackupIfNeeded($pending, is_string($dbBackupFile) ? $dbBackupFile : null);
        }
    }

    out('TIPIcms updater');
    out('root: ' . $root);
    out('from: ' . $fromVersion);
    out('to: ' . $toVersion);
    out('dry-run: ' . ($dryRun ? 'YES' : 'NO'));
    out('backup dir: ' . $backupDir);
    out('source files: ' . count($sourceFiles));
    out('bootstrap migrations: ' . count($bootstrapped));
    out('pending migrations: ' . count($pending));

    if ($bootstrapVersion !== null && $bootstrapPlan !== []) {
        out('Migracje do bootstrapu (rejestracja bez DDL):');
        foreach ($bootstrapPlan as $item) {
            out('  - ' . $item['name'] . ' [' . $item['version'] . ']');
        }
    }

    if ($sourceFiles !== []) {
        out('Pliki do podmiany:');
        foreach (array_keys($sourceFiles) as $relative) {
            out('  - ' . $relative);
        }
    }

    if ($pending !== []) {
        out('Migracje do uruchomienia:');
        foreach ($pending as $file) {
            out('  - ' . basename($file));
        }
    }

    $backedUp = [];
    $copied = [];
    $migrated = [];
    $cleared = [];

    if ($sourceFiles !== []) {
        $backedUp = backupFiles(array_keys($sourceFiles), $root, $backupDir, $dryRun);
        $copied = copySourceFiles($sourceFiles, $root, $dryRun);
    }

    if ($options['migrate'] && $pdo instanceof PDO && $pending !== []) {
        $migrated = runMigrations($pdo, $pending, $toVersion, $dryRun);
    }

    if ($options['clear-cache']) {
        $cacheDirs = [
            'cache' => $root . '/cache',
            'tmp' => $root . '/tmp',
        ];

        foreach ($cacheDirs as $label => $dir) {
            $cleared[$label] = clearDirectoryContents($dir, $dryRun);
        }
    }

    out('---');
    out('Backup files: ' . count($backedUp));
    out('Copied files: ' . count($copied));
    out('Bootstrap registrations: ' . count($bootstrapped));
    out('Migrations applied: ' . count($migrated));
    out('Post-migration scripts: 0');
    out('Cache cleanup: ' . ($cleared === [] ? 'NO' : json_encode($cleared, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
    if ($sourceFiles === [] && $toVersion !== $currentVersion) {
        out('UWAGA: --to zmienia tylko kontekst raportu/migracji. VERSION i pliki core nie zostaly podmienione, bo nie podano --source z paczka plikow.');
    }
    out($dryRun ? 'DRY-RUN OK' : 'UPDATE OK');
    exit(0);
} catch (Throwable $e) {
    err('Blad: ' . $e->getMessage());
    exit(1);
}
