<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Dostep tylko z CLI.\n";
    exit(1);
}

function tipi31Out(string $message): void
{
    fwrite(STDOUT, $message . PHP_EOL);
}

function tipi31Err(string $message): void
{
    fwrite(STDERR, $message . PHP_EOL);
}

function tipi31Usage(): void
{
    tipi31Out('TIPIcms 3.1.0 migration preflight');
    tipi31Out('Uzycie: php sky/cli/migrate31.php [opcje]');
    tipi31Out('  --check      sprawdz gotowosc danych do cutover 3.1.0 (domyslnie)');
    tipi31Out('  --strict     traktuj obecne tabele legacy z danymi jako blokujace');
    tipi31Out('  --json       zwroc raport jako JSON');
    tipi31Out('  --help       pokaz pomoc');
}

function tipi31ParseArgs(array $argv): array
{
    $options = [
        'check' => true,
        'strict' => false,
        'json' => false,
        'help' => false,
    ];

    foreach (array_slice($argv, 1) as $arg) {
        if ($arg === '--check') {
            $options['check'] = true;
            continue;
        }
        if ($arg === '--strict') {
            $options['strict'] = true;
            continue;
        }
        if ($arg === '--json') {
            $options['json'] = true;
            continue;
        }
        if ($arg === '--help' || $arg === '-h') {
            $options['help'] = true;
            continue;
        }

        throw new InvalidArgumentException('Nieznana opcja: ' . $arg);
    }

    return $options;
}

function tipi31LoadDbConfig(string $root): array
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

function tipi31ConnectPdo(array $db): PDO
{
    return new PDO(
        'mysql:host=' . $db['host'] . ';dbname=' . $db['dbname'] . ';charset=utf8mb4',
        $db['username'],
        $db['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
}

function tipi31TableExists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare('SHOW TABLES LIKE :table');
    $stmt->execute([':table' => $table]);

    return (bool) $stmt->fetch();
}

function tipi31CountRows(PDO $pdo, string $table): int
{
    if (!tipi31TableExists($pdo, $table)) {
        return 0;
    }

    $stmt = $pdo->query('SELECT COUNT(*) AS `count_rows` FROM `' . $table . '`');
    $row = $stmt->fetch();

    return (int) ($row['count_rows'] ?? 0);
}

function tipi31ColumnExists(PDO $pdo, string $table, string $column): bool
{
    if (!tipi31TableExists($pdo, $table)) {
        return false;
    }

    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS `count_columns` '
        . 'FROM `information_schema`.`columns` '
        . 'WHERE `table_schema` = DATABASE() AND `table_name` = :table AND `column_name` = :column'
    );
    $stmt->execute([':table' => $table, ':column' => $column]);
    $row = $stmt->fetch();

    return (int) ($row['count_columns'] ?? 0) > 0;
}

function tipi31MissingColumns(PDO $pdo): array
{
    $required = [
        'tipi_modules' => ['typ_id', 'panel_menu', 'icon', 'sort', 'admin_view', 'site_type'],
        'cms_settings' => ['scope', 'key', 'value', 'value_type', 'label', 'is_public'],
        'blocks' => ['nazwa', 'typ', 'tresc', 'dest', 'strona', 'sort', 'status'],
    ];

    $missing = [];
    foreach ($required as $table => $columns) {
        foreach ($columns as $column) {
            if (!tipi31ColumnExists($pdo, $table, $column)) {
                $missing[] = $table . '.' . $column;
            }
        }
    }

    return $missing;
}

function tipi31CanonicalSettingKey(string $key): string
{
    return match ($key) {
        'smtp_user' => 'smtp_login',
        'smtp_from' => 'smtp_mail',
        'ga_code' => 'analitics',
        default => $key,
    };
}

function tipi31FetchCoreSettingKeys(PDO $pdo): array
{
    if (!tipi31TableExists($pdo, 'cms_settings')) {
        return [];
    }

    $stmt = $pdo->query("SELECT `key` FROM `cms_settings` WHERE `scope` = 'core'");
    $keys = [];
    while ($row = $stmt->fetch()) {
        $key = trim((string) ($row['key'] ?? ''));
        if ($key !== '') {
            $keys[$key] = true;
        }
    }

    return $keys;
}

function tipi31MissingSettings(PDO $pdo): array
{
    $canonical = tipi31FetchCoreSettingKeys($pdo);
    $legacyKeys = [];

    if (tipi31TableExists($pdo, 'sky')) {
        $stmt = $pdo->query("SELECT `name` FROM `sky` WHERE `name` <> ''");
        while ($row = $stmt->fetch()) {
            $legacyKeys[tipi31CanonicalSettingKey((string) ($row['name'] ?? ''))] = true;
        }
    }

    if (tipi31TableExists($pdo, 'config')) {
        $stmt = $pdo->query("SELECT `key` FROM `config` WHERE `key` <> ''");
        while ($row = $stmt->fetch()) {
            $legacyKeys[tipi31CanonicalSettingKey((string) ($row['key'] ?? ''))] = true;
        }
    }

    $missing = [];
    foreach (array_keys($legacyKeys) as $key) {
        if ($key !== '' && !isset($canonical[$key])) {
            $missing[] = $key;
        }
    }

    sort($missing);
    return $missing;
}

function tipi31MissingModules(PDO $pdo): array
{
    if (!tipi31TableExists($pdo, 'typ') || !tipi31TableExists($pdo, 'tipi_modules')) {
        return [];
    }

    $stmt = $pdo->query(
        'SELECT t.`name` FROM `typ` t '
        . 'LEFT JOIN `tipi_modules` tm ON tm.`name` = t.`name` '
        . "WHERE t.`name` <> '' AND tm.`id` IS NULL "
        . 'ORDER BY t.`name` ASC'
    );

    $missing = [];
    while ($row = $stmt->fetch()) {
        $missing[] = (string) ($row['name'] ?? '');
    }

    return array_values(array_filter($missing));
}

function tipi31UnmergedRootBoxIds(PDO $pdo): array
{
    if (!tipi31TableExists($pdo, 'root_box')) {
        return [];
    }
    if (!tipi31TableExists($pdo, 'blocks')) {
        return [];
    }

    $stmt = $pdo->query('SELECT `id` FROM `root_box` ORDER BY `id` ASC');
    $check = $pdo->prepare("SELECT `id` FROM `blocks` WHERE `tresc` LIKE :marker LIMIT 1");

    $missing = [];
    while ($row = $stmt->fetch()) {
        $id = (int) ($row['id'] ?? 0);
        if ($id <= 0) {
            continue;
        }

        $check->execute([':marker' => '%ROOTBOX:id=' . $id . ';%']);
        if (!$check->fetch()) {
            $missing[] = $id;
        }
    }

    return $missing;
}

function tipi31BuildReport(PDO $pdo, bool $strict): array
{
    $requiredTables = ['cms_settings', 'tipi_modules', 'blocks'];
    $legacyTables = ['sky', 'config', 'typ', 'root_box'];

    $missingRequired = [];
    foreach ($requiredTables as $table) {
        if (!tipi31TableExists($pdo, $table)) {
            $missingRequired[] = $table;
        }
    }

    $legacyCounts = [];
    foreach ($legacyTables as $table) {
        $legacyCounts[$table] = [
            'exists' => tipi31TableExists($pdo, $table),
            'rows' => tipi31CountRows($pdo, $table),
        ];
    }

    $missingSettings = tipi31MissingSettings($pdo);
    $missingModules = tipi31MissingModules($pdo);
    $missingColumns = tipi31MissingColumns($pdo);
    $unmergedRootBoxIds = tipi31UnmergedRootBoxIds($pdo);
    $blockers = [];
    foreach ($missingRequired as $table) {
        $blockers[] = 'Brak wymaganej tabeli: ' . $table;
    }
    if ($missingSettings !== []) {
        $blockers[] = 'Brak ustawien w cms_settings: ' . implode(', ', array_slice($missingSettings, 0, 20));
    }
    if ($missingModules !== []) {
        $blockers[] = 'Brak modulow w tipi_modules: ' . implode(', ', array_slice($missingModules, 0, 20));
    }
    if ($missingColumns !== []) {
        $blockers[] = 'Brak kolumn schematu 3.1.0: ' . implode(', ', array_slice($missingColumns, 0, 20));
    }
    if ($unmergedRootBoxIds !== []) {
        $blockers[] = 'Niezmigrowane root_box ID: ' . implode(', ', array_slice($unmergedRootBoxIds, 0, 20));
    }
    if ($strict) {
        foreach ($legacyCounts as $table => $state) {
            if ($state['exists'] && $state['rows'] > 0) {
                $blockers[] = 'Strict: tabela legacy ma dane: ' . $table . ' (' . $state['rows'] . ')';
            }
        }
    }

    return [
        'ok' => $blockers === [],
        'strict' => $strict,
        'required_tables_missing' => $missingRequired,
        'required_columns_missing' => $missingColumns,
        'legacy_tables' => $legacyCounts,
        'missing_settings' => $missingSettings,
        'missing_modules' => $missingModules,
        'unmerged_root_box_ids' => $unmergedRootBoxIds,
        'blockers' => $blockers,
    ];
}

function tipi31PrintReport(array $report): void
{
    tipi31Out('TIPIcms 3.1.0 preflight');
    tipi31Out('status: ' . ($report['ok'] ? 'OK' : 'BLOCKED'));
    tipi31Out('strict: ' . ($report['strict'] ? 'YES' : 'NO'));
    tipi31Out('');
    tipi31Out('Legacy tables:');
    foreach ($report['legacy_tables'] as $table => $state) {
        tipi31Out('- ' . $table . ': ' . ($state['exists'] ? 'exists' : 'missing') . ', rows=' . $state['rows']);
    }
    tipi31Out('');
    tipi31Out('Missing required tables: ' . count($report['required_tables_missing']));
    tipi31Out('Missing required columns: ' . count($report['required_columns_missing']));
    tipi31Out('Missing settings: ' . count($report['missing_settings']));
    tipi31Out('Missing modules: ' . count($report['missing_modules']));
    tipi31Out('Unmerged root_box rows: ' . count($report['unmerged_root_box_ids']));

    if ($report['blockers'] !== []) {
        tipi31Out('');
        tipi31Out('Blockers:');
        foreach ($report['blockers'] as $blocker) {
            tipi31Out('- ' . $blocker);
        }
    }
}

try {
    $root = dirname(__DIR__, 2);
    $options = tipi31ParseArgs($argv);

    if ($options['help']) {
        tipi31Usage();
        exit(0);
    }

    $pdo = tipi31ConnectPdo(tipi31LoadDbConfig($root));
    $report = tipi31BuildReport($pdo, (bool) $options['strict']);

    if ($options['json']) {
        tipi31Out((string) json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    } else {
        tipi31PrintReport($report);
    }

    exit($report['ok'] ? 0 : 2);
} catch (Throwable $e) {
    tipi31Err('Blad: ' . $e->getMessage());
    exit(1);
}
