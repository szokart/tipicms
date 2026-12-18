<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "CLI only.\n";
    exit(1);
}

function diagOut(string $label, mixed $value = null): void
{
    if (is_bool($value)) {
        $value = $value ? 'YES' : 'NO';
    } elseif (is_array($value)) {
        $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } elseif ($value === null) {
        $value = '';
    }

    echo str_pad($label, 28, ' ') . ': ' . $value . PHP_EOL;
}

function diagDbConfig(string $root): array
{
    $path = $root . '/sky/core/xml/db.xml';
    if (!is_file($path)) {
        throw new RuntimeException('Missing sky/core/xml/db.xml');
    }

    $xml = @simplexml_load_file($path);
    if ($xml === false || !isset($xml->db)) {
        throw new RuntimeException('Invalid sky/core/xml/db.xml');
    }

    return [
        'host' => trim((string) ($xml->db->host ?? '')),
        'dbname' => trim((string) ($xml->db->dbname ?? '')),
        'username' => trim((string) ($xml->db->username ?? '')),
        'password' => (string) ($xml->db->password ?? ''),
        'prefix' => preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($xml->db->prefix ?? '')),
    ];
}

function diagPdo(array $db): PDO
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

function diagTableExists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare('SHOW TABLES LIKE :table');
    $stmt->execute([':table' => $table]);
    return (bool) $stmt->fetch();
}

function diagMask(string $key, mixed $value): string
{
    $value = (string) $value;
    if ($value === '') {
        return '(empty)';
    }

    if (str_contains($key, 'pass')) {
        return '*** len=' . strlen($value);
    }

    return $value;
}

function diagFetchSettings(PDO $pdo, string $table, string $keyColumn, string $valueColumn, array $keys, string $where = ''): array
{
    if ($keys === []) {
        return [];
    }

    $params = [];
    $placeholders = [];
    foreach ($keys as $i => $key) {
        $name = ':k' . $i;
        $placeholders[] = $name;
        $params[$name] = $key;
    }

    $sql = 'SELECT `' . $keyColumn . '` AS k, `' . $valueColumn . '` AS v FROM `' . $table . '` WHERE ' . $where . ' `' . $keyColumn . '` IN (' . implode(',', $placeholders) . ')';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $rows = [];
    while ($row = $stmt->fetch()) {
        $rows[(string) $row['k']] = (string) $row['v'];
    }

    return $rows;
}

$root = TIPI_ROOT_DIR;
$keys = [
    'site_email',
    'nemail',
    'smtp_host',
    'smtp_port',
    'smtp_login',
    'smtp_user',
    'smtp_pass',
    'smtp_mail',
    'smtp_from',
    'tipi_profile',
    'tipi_profile_bar',
];

try {
    diagOut('TIPIcms runtime diag');
    diagOut('time', date('Y-m-d H:i:s'));
    diagOut('php', PHP_VERSION);
    diagOut('root', $root);

    $profileLog = $root . '/var/log/profile.log';
    $slowLog = $root . '/var/log/slow.log';
    diagOut('var/log exists', is_dir($root . '/var/log'));
    diagOut('var/log writable', is_writable($root . '/var/log'));
    diagOut('profile.log exists', is_file($profileLog));
    diagOut('profile.log size', is_file($profileLog) ? filesize($profileLog) : 0);
    diagOut('slow.log exists', is_file($slowLog));
    diagOut('logs/logs.log exists', is_file($root . '/logs/logs.log'));

    $db = diagDbConfig($root);
    diagOut('database', $db['dbname']);
    diagOut('prefix', $db['prefix']);

    $pdo = diagPdo($db);
    foreach (['cms_settings', 'tipi_modules', 'blocks', 'redirect'] as $logicalTable) {
        diagOut('table ' . $logicalTable, diagTableExists($pdo, $db['prefix'] . $logicalTable));
    }

    $sources = [];
    if (diagTableExists($pdo, $db['prefix'] . 'cms_settings')) {
        $sources['cms_settings'] = diagFetchSettings($pdo, $db['prefix'] . 'cms_settings', 'key', 'value', $keys, "`scope` = 'core' AND");
    }

    foreach ($sources as $source => $values) {
        diagOut($source . ' rows', count($values));
        foreach ($keys as $key) {
            if (array_key_exists($key, $values)) {
                diagOut($source . ' ' . $key, diagMask($key, $values[$key]));
            }
        }
    }
} catch (Throwable $e) {
    diagOut('ERROR', $e->getMessage());
    exit(1);
}
