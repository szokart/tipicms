<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli' || getenv('TIPI_ALLOW_MYSQL_INTEGRATION') !== '1') {
    fwrite(STDERR, "Set TIPI_ALLOW_MYSQL_INTEGRATION=1 to run the isolated MySQL smoke test.\n");
    exit(2);
}

$host = getenv('TIPI_TEST_DB_HOST') ?: '127.0.0.1';
$port = (int) (getenv('TIPI_TEST_DB_PORT') ?: 3306);
$user = getenv('TIPI_TEST_DB_USER') ?: 'root';
$password = getenv('TIPI_TEST_DB_PASSWORD') ?: '';
$database = 'tipicms_272_rc1_' . getmypid() . '_' . bin2hex(random_bytes(3)) . '_test';
$root = dirname(__DIR__, 2);

function mysqlExpect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }
}

function executeSqlFile(PDO $pdo, string $path): void
{
    $sql = (string) file_get_contents($path);
    foreach (preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [] as $statement) {
        if (trim($statement) !== '') {
            $pdo->exec($statement);
        }
    }
}

$server = new PDO(
    sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $host, $port),
    $user,
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

try {
    $server->exec('CREATE DATABASE `' . $database . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $database),
        $user,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    $pdo->exec('CREATE TABLE `root` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT, `tresc` MEDIUMTEXT NULL, PRIMARY KEY (`id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $pdo->exec('CREATE TABLE `posts` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT, `tresc` MEDIUMTEXT NULL, PRIMARY KEY (`id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $pdo->exec('CREATE TABLE `cms_audit_log` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `user_id` INT UNSIGNED NULL,
        `action` VARCHAR(100) NOT NULL,
        `entity` VARCHAR(100) NULL,
        `entity_id` VARCHAR(64) NULL,
        `ip` VARCHAR(45) NULL,
        `user_agent` VARCHAR(255) NULL,
        `details` TEXT NULL,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    executeSqlFile($pdo, $root . '/sky/core/migrations/0014_content_builder.sql');
    executeSqlFile($pdo, $root . '/sky/core/migrations/0015_content_builder_drafts.sql');

    if (!defined('ROOT_DIR')) {
        define('ROOT_DIR', $root . DIRECTORY_SEPARATOR);
    }
    require_once $root . '/sky/core/db.php';
    $config = new ReflectionProperty(Db::class, 'config');
    $config->setAccessible(true);
    $config->setValue(null, [
        'host' => $host,
        'port' => $port,
        'dbname' => $database,
        'username' => $user,
        'password' => $password,
        'prefix' => '',
        'charset' => 'utf8mb4',
    ]);

    require_once $root . '/src/Tipi/Core/ContentBuilder/BlockType.php';
    require_once $root . '/src/Tipi/Core/ContentBuilder/TextBlock.php';
    require_once $root . '/src/Tipi/Core/ContentBuilder/ImageBlock.php';
    require_once $root . '/src/Tipi/Core/ContentBuilder/HeadingBlock.php';
    require_once $root . '/src/Tipi/Core/ContentBuilder/ButtonBlock.php';
    require_once $root . '/src/Tipi/Core/ContentBuilder/SpacerBlock.php';
    require_once $root . '/src/Tipi/Core/ContentBuilder/EmbedBlock.php';
    require_once $root . '/src/Tipi/Core/ContentBuilder/FaqBlock.php';
    require_once $root . '/src/Tipi/Core/ContentBuilder/WidgetRegistry.php';
    require_once $root . '/src/Tipi/Core/ContentBuilder/WidgetBlock.php';
    require_once $root . '/src/Tipi/Core/ContentBuilder/BlockRegistry.php';
    require_once $root . '/src/Tipi/Core/ContentBuilder/Document.php';
    require_once $root . '/src/Tipi/Core/ContentBuilder/Sanitizer.php';
    require_once $root . '/src/Tipi/Core/ContentBuilder/Renderer.php';
    require_once $root . '/src/Tipi/Core/ContentBuilder/MediaLibrary.php';
    require_once $root . '/sky/core/contentbuilder.php';

    $_SESSION['tipi_admin_user_id'] = 17;
    mysqlExpect(Db::insert('root', ['tresc' => '<p>Legacy MySQL</p>']) !== false, 'insert strony bazowej');
    $pageId = (int) Db::lastInsertId();
    $documentV1 = ['rows' => [['columns' => [[
        'width' => 12,
        'blocks' => [['type' => 'text', 'content' => '<p>MySQL V1</p>']],
    ]]]]];
    ContentBuilder::saveDraft('page', $pageId, 0, [
        'mode' => 'builder', 'profile' => 'bootstrap_3', 'document' => $documentV1,
    ]);
    mysqlExpect(ContentBuilder::publishDraft('page', $pageId, 0) === 1, 'publikacja wersji 1');

    $documentV2 = $documentV1;
    $documentV2['rows'][0]['columns'][0]['blocks'][0]['content'] = '<p>MySQL V2</p>';
    ContentBuilder::saveDraft('page', $pageId, 1, [
        'mode' => 'builder', 'profile' => 'bootstrap_5', 'document' => $documentV2,
    ]);
    mysqlExpect(ContentBuilder::publishDraft('page', $pageId, 1) === 2, 'publikacja wersji 2');
    mysqlExpect(str_contains(ContentBuilder::render('page', $pageId, ''), 'MySQL V2'), 'frontend wersji 2');
    mysqlExpect(ContentBuilder::rollback('page', $pageId, 1) === 3, 'rollback do wersji 1');
    mysqlExpect(str_contains(ContentBuilder::render('page', $pageId, ''), 'MySQL V1'), 'frontend po rollbacku');

    $tables = ['cms_content_layouts', 'cms_content_revisions', 'cms_content_drafts'];
    foreach ($tables as $table) {
        $exists = $pdo->query("SHOW TABLES LIKE " . $pdo->quote($table))->fetchColumn();
        mysqlExpect($exists === $table, 'migracja utworzyla ' . $table);
    }
    mysqlExpect((int) $pdo->query('SELECT COUNT(*) FROM cms_content_revisions')->fetchColumn() === 3, 'trzy rewizje');
    mysqlExpect((int) $pdo->query('SELECT COUNT(*) FROM cms_content_drafts')->fetchColumn() === 0, 'brak szkicu po publikacji');
    mysqlExpect((int) $pdo->query("SELECT COUNT(*) FROM cms_audit_log WHERE action IN ('content_builder.publish','content_builder.rollback')")->fetchColumn() === 3, 'audit publish/rollback');

    Db::close();
    $pdo = null;
    echo "Content Builder MySQL migration/workflow smoke OK\n";
} finally {
    if (class_exists('Db', false)) {
        Db::close();
    }
    $server->exec('DROP DATABASE IF EXISTS `' . $database . '`');
}
