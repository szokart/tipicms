<?php
/**
 * Awaryjny reset hasla administratora TIPIcms.
 *
 * Uzycie (CLI z roota projektu):
 *   php sky/cli/admin_reset.php <email_admina> <nowe_haslo>
 *
 * Skrypt:
 *  - dziala tylko z linii polecen,
 *  - nie ujawnia stanu konta i nie wysyla maili,
 *  - hashuje haslo bcryptem (password_hash),
 *  - czysci ewentualny token resetu.
 *
 * Po uzyciu zaleca sie usunac plik z serwera.
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Dostep tylko z CLI.\n";
    exit(1);
}

if ($argc < 3) {
    fwrite(STDERR, "Uzycie: php sky/cli/admin_reset.php <email> <nowe_haslo>\n");
    exit(1);
}

$email = trim((string) $argv[1]);
$password = (string) $argv[2];

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Nieprawidlowy adres e-mail.\n");
    exit(1);
}
if (strlen($password) < 8) {
    fwrite(STDERR, "Haslo musi miec co najmniej 8 znakow.\n");
    exit(1);
}

$root = dirname(__DIR__, 2);
if (!defined('ROOT_DIR')) {
    define('ROOT_DIR', $root . DIRECTORY_SEPARATOR);
}

function loadDbConfig(string $root): array
{
    $dbConfigPath = $root . '/sky/core/xml/db.xml';
    if (!file_exists($dbConfigPath)) {
        throw new RuntimeException('Brak pliku konfiguracyjnego sky/core/xml/db.xml - czy CMS jest zainstalowany?');
    }

    $xml = @simplexml_load_file($dbConfigPath);
    if ($xml === false || !isset($xml->db)) {
        throw new RuntimeException('Niepoprawny plik konfiguracyjny DB: sky/core/xml/db.xml');
    }

    return [
        'host' => trim((string) ($xml->db->host ?? '')),
        'dbname' => trim((string) ($xml->db->dbname ?? '')),
        'username' => trim((string) ($xml->db->username ?? '')),
        'password' => (string) ($xml->db->password ?? ''),
        'prefix' => preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($xml->db->prefix ?? '')),
    ];
}

function loadUsersColumns(PDO $pdo, string $table): array
{
    $statement = $pdo->query('SHOW COLUMNS FROM `' . $table . '`');
    if (!$statement) {
        throw new RuntimeException('Nie udalo sie odczytac struktury tabeli users.');
    }

    $columns = [];
    while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
        if (isset($row['Field'])) {
            $columns[$row['Field']] = true;
        }
    }

    return $columns;
}

function buildUpdateSql(array $columns): array
{
    $setParts = ['`pass` = :pass'];

    if (isset($columns['akt'])) {
        $setParts[] = '`akt` = 1';
    }
    if (isset($columns['reset_token'])) {
        $setParts[] = '`reset_token` = NULL';
    }
    if (isset($columns['reset_expires'])) {
        $setParts[] = '`reset_expires` = 0';
    }
    if (isset($columns['password_changed_at'])) {
        $setParts[] = '`password_changed_at` = NOW()';
    }
    if (isset($columns['failed_attempts'])) {
        $setParts[] = '`failed_attempts` = 0';
    }
    if (isset($columns['locked_until'])) {
        $setParts[] = '`locked_until` = NULL';
    }

    return $setParts;
}

try {
    $db = loadDbConfig($root);
    if ($db['host'] === '' || $db['dbname'] === '' || $db['username'] === '') {
        throw new RuntimeException('Brak wymaganych parametrow DB w sky/core/xml/db.xml');
    }

    $pdo = new PDO(
        'mysql:host=' . $db['host'] . ';dbname=' . $db['dbname'] . ';charset=utf8mb4',
        $db['username'],
        $db['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    $usersTable = $db['prefix'] . 'users';
    $columns = loadUsersColumns($pdo, $usersTable);
    if (!isset($columns['pass']) || !isset($columns['emailo'])) {
        throw new RuntimeException('Tabela users nie zawiera wymaganych kolumn pass/emailo.');
    }

    $select = $pdo->prepare('SELECT `id`, `emailo` FROM `' . $usersTable . '` WHERE `emailo` = :email LIMIT 1');
    $select->execute([':email' => $email]);
    $row = $select->fetch();
    if (!$row || empty($row['id'])) {
        fwrite(STDERR, "Nie znaleziono uzytkownika o adresie {$email}.\n");
        exit(2);
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);

    $updateSql = 'UPDATE `' . $usersTable . '` SET ' . implode(', ', buildUpdateSql($columns)) . ' WHERE `id` = :uid';
    $update = $pdo->prepare($updateSql);
    $update->execute([
        ':pass' => $hash,
        ':uid' => (int) $row['id'],
    ]);

    fwrite(STDOUT, "OK: haslo dla {$email} zostalo ustawione (bcrypt). Konto jest aktywne.\n");
    fwrite(STDOUT, "Zaloguj sie i USUN ten skrypt z serwera (sky/cli/admin_reset.php).\n");
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, "Blad: " . $e->getMessage() . "\n");
    exit(1);
}
