<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (PHP_SAPI !== 'cli') {
	http_response_code(403);
	echo "Dostep tylko z CLI.\n";
	exit(1);
}

$root = dirname(__DIR__, 2);
$writeProbe = in_array('--write-probe', $argv, true);

function out(string $label, $value = null): void
{
	if ($value === null) {
		fwrite(STDOUT, $label . "\n");
		return;
	}

	if (is_bool($value)) {
		$value = $value ? 'YES' : 'NO';
	} elseif (is_array($value)) {
		$value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	}

	fwrite(STDOUT, str_pad($label, 34, ' ') . ': ' . $value . "\n");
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
		'prefix' => preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($xml->db->prefix ?? '')),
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
		]
	);
}

function tableExists(PDO $pdo, string $table): bool
{
	$stmt = $pdo->prepare('SHOW TABLES LIKE :table');
	$stmt->execute([':table' => $table]);
	return (bool) $stmt->fetch();
}

function getColumns(PDO $pdo, string $table): array
{
	$stmt = $pdo->query('SHOW COLUMNS FROM `' . $table . '`');
	$rows = [];
	while ($row = $stmt->fetch()) {
		$rows[] = $row;
	}
	return $rows;
}

function getIndexes(PDO $pdo, string $table): array
{
	$stmt = $pdo->query('SHOW INDEX FROM `' . $table . '`');
	$rows = [];
	while ($row = $stmt->fetch()) {
		$rows[] = $row;
	}
	return $rows;
}

function getTableStatus(PDO $pdo, string $table): ?array
{
	$stmt = $pdo->prepare('SHOW TABLE STATUS LIKE :table');
	$stmt->execute([':table' => $table]);
	$row = $stmt->fetch();
	return $row ?: null;
}

function tailFile(string $path, int $lines = 20): array
{
	if (!is_file($path) || !is_readable($path)) {
		return [];
	}

	$content = @file($path, FILE_IGNORE_NEW_LINES);
	if (!is_array($content)) {
		return [];
	}

	return array_slice($content, -$lines);
}

function summarizeValue(string $key, $value): string
{
	$value = (string) $value;
	if ($value === '') {
		return '(puste)';
	}

	if (strpos($key, 'pass') !== false) {
		return '*** len=' . strlen($value);
	}

	if (strlen($value) > 120) {
		return substr($value, 0, 117) . '...';
	}

	return $value;
}

function dumpSkyEntries(PDO $pdo, string $table, array $keys): array
{
	$placeholders = [];
	$params = [];
	foreach ($keys as $i => $key) {
		$placeholder = ':k' . $i;
		$placeholders[] = $placeholder;
		$params[$placeholder] = $key;
	}

	$sql = 'SELECT * FROM `' . $table . '` WHERE `name` IN (' . implode(', ', $placeholders) . ') ORDER BY `name`, `ext`, `id`';
	$stmt = $pdo->prepare($sql);
	$stmt->execute($params);
	return $stmt->fetchAll();
}

function dumpConfigEntries(PDO $pdo, string $table, array $keys): array
{
	$placeholders = [];
	$params = [];
	foreach ($keys as $i => $key) {
		$placeholder = ':k' . $i;
		$placeholders[] = $placeholder;
		$params[$placeholder] = $key;
	}

	$sql = 'SELECT * FROM `' . $table . '` WHERE `key` IN (' . implode(', ', $placeholders) . ') ORDER BY `key`';
	$stmt = $pdo->prepare($sql);
	$stmt->execute($params);
	return $stmt->fetchAll();
}

function runWriteProbe(PDO $pdo, string $table): array
{
	$probeName = '__settings_diag_probe';
	$probeValue = 'diag_' . date('Ymd_His') . '_' . getmypid();
	$steps = [];

	try {
		$insert = $pdo->prepare('INSERT INTO `' . $table . '` (`name`, `value`, `ext`) VALUES (:name, :value, 1)');
		$insert->execute([':name' => $probeName, ':value' => $probeValue]);
		$steps[] = 'insert=OK';

		$update = $pdo->prepare('UPDATE `' . $table . '` SET `value` = :value WHERE `name` = :name');
		$update->execute([':name' => $probeName, ':value' => $probeValue . '_updated']);
		$steps[] = 'update_rows=' . $update->rowCount();

		$delete = $pdo->prepare('DELETE FROM `' . $table . '` WHERE `name` = :name');
		$delete->execute([':name' => $probeName]);
		$steps[] = 'delete_rows=' . $delete->rowCount();
	} catch (Throwable $e) {
		$steps[] = 'error=' . $e->getMessage();
	}

	return $steps;
}

try {
	out('TIPIcms settings diag');
	out('time', date('Y-m-d H:i:s'));
	out('php', PHP_VERSION);
	out('root', $root);
	out('write probe', $writeProbe);

	$db = loadDbConfig($root);
	$pdo = connectPdo($db);

	$skyTable = $db['prefix'] . 'sky';
	$configTable = $db['prefix'] . 'config';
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
	];

	$hasSky = tableExists($pdo, $skyTable);
	$hasConfig = tableExists($pdo, $configTable);
	out('table sky exists', $hasSky);
	out('table config exists', $hasConfig);

	if ($hasSky) {
		$skyColumns = getColumns($pdo, $skyTable);
		$skyIndexes = getIndexes($pdo, $skyTable);
		$skyStatus = getTableStatus($pdo, $skyTable);
		out('sky columns', array_map(static function ($row) {
			return [
				'Field' => $row['Field'] ?? '',
				'Type' => $row['Type'] ?? '',
				'Key' => $row['Key'] ?? '',
				'Extra' => $row['Extra'] ?? '',
			];
		}, $skyColumns));
		out('sky indexes', array_map(static function ($row) {
			return [
				'Key_name' => $row['Key_name'] ?? '',
				'Column_name' => $row['Column_name'] ?? '',
				'Non_unique' => $row['Non_unique'] ?? '',
			];
		}, $skyIndexes));
		if ($skyStatus !== null) {
			out('sky engine', $skyStatus['Engine'] ?? '');
			out('sky auto_increment', $skyStatus['Auto_increment'] ?? '');
		}

		$skyEntries = dumpSkyEntries($pdo, $skyTable, $keys);
		out('sky matching rows', count($skyEntries));
		foreach ($skyEntries as $row) {
			$key = (string) ($row['name'] ?? '');
			out('sky ' . $key, [
				'id' => $row['id'] ?? '',
				'ext' => $row['ext'] ?? '',
				'value' => summarizeValue($key, $row['value'] ?? ''),
			]);
		}

		if ($writeProbe) {
			out('sky write probe', runWriteProbe($pdo, $skyTable));
		}
	}

	if ($hasConfig) {
		$configEntries = dumpConfigEntries($pdo, $configTable, $keys);
		out('config matching rows', count($configEntries));
		foreach ($configEntries as $row) {
			$key = (string) ($row['key'] ?? '');
			out('config ' . $key, [
				'value' => summarizeValue($key, $row['value'] ?? ''),
				'label' => $row['label'] ?? '',
			]);
		}
	}

	$logPaths = [
		tipi_admin_fs_path('logs/admin_errors.log'),
		$root . '/sky/logs/logs_admin.log',
		$root . '/logs/logs.log',
	];

	foreach ($logPaths as $logPath) {
		out('log path', $logPath);
		out('log exists', is_file($logPath));
		out('log readable', is_readable($logPath));
		$tail = tailFile($logPath, 15);
		if (!empty($tail)) {
			out('log tail', $tail);
		}
	}

	exit(0);
} catch (Throwable $e) {
	fwrite(STDERR, 'Blad: ' . $e->getMessage() . "\n");
	exit(1);
}