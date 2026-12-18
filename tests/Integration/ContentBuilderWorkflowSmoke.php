<?php

declare(strict_types=1);

final class ContentBuilderFakeStatement
{
    public int $index = 0;

    public function __construct(public array $rows)
    {
    }
}

final class Db
{
    public static array $tables = [
        'root' => [['id' => 1, 'tresc' => '<p>Legacy</p>']],
        'posts' => [],
        'cms_content_layouts' => [],
        'cms_content_revisions' => [],
        'cms_content_drafts' => [],
        'cms_audit_log' => [],
    ];
    private static int $lastId = 0;
    private static ?array $snapshot = null;

    public static function select(string $table, string|array|null $where = null, string $select = '*', ?string $sort = null, ?string $limit = null, array $params = []): ContentBuilderFakeStatement|false
    {
        $rows = self::$tables[$table] ?? [];
        if (is_array($where)) {
            $rows = array_values(array_filter($rows, static function (array $row) use ($where): bool {
                foreach ($where as $column => $value) {
                    if (($row[$column] ?? null) != $value) {
                        return false;
                    }
                }
                return true;
            }));
        }
        if ($sort === 'version DESC') {
            usort($rows, static fn (array $a, array $b): int => (int) $b['version'] <=> (int) $a['version']);
        }
        if ($limit !== null) {
            $rows = array_slice($rows, 0, max(0, (int) $limit));
        }
        return new ContentBuilderFakeStatement($rows);
    }

    public static function fetch(ContentBuilderFakeStatement|false $statement, string $mode = 'ASSOC'): array|false
    {
        if ($statement === false || !isset($statement->rows[$statement->index])) {
            return false;
        }
        return $statement->rows[$statement->index++];
    }

    public static function fetchAll(ContentBuilderFakeStatement|false $statement, string $mode = 'ASSOC'): array
    {
        return $statement === false ? [] : $statement->rows;
    }

    public static function insert(string $table, array $data): ContentBuilderFakeStatement|false
    {
        $id = ++self::$lastId;
        $data['id'] = $data['id'] ?? $id;
        $data['created_at'] = $data['created_at'] ?? '2026-06-30 12:00:00';
        $data['updated_at'] = $data['updated_at'] ?? '2026-06-30 12:00:00';
        self::$tables[$table][] = $data;
        self::$lastId = (int) $data['id'];
        return new ContentBuilderFakeStatement([]);
    }

    public static function update(string $table, array $data, string|array $where = [], array $whereParams = []): ContentBuilderFakeStatement|false
    {
        if (!is_array($where)) {
            return false;
        }
        foreach (self::$tables[$table] as &$row) {
            $matches = true;
            foreach ($where as $column => $value) {
                if (($row[$column] ?? null) != $value) {
                    $matches = false;
                    break;
                }
            }
            if ($matches) {
                $row = array_merge($row, $data);
            }
        }
        unset($row);
        return new ContentBuilderFakeStatement([]);
    }

    public static function delete(string $table, string|array|null $where = null, array $params = []): ContentBuilderFakeStatement|false
    {
        if (!is_array($where)) {
            return false;
        }
        self::$tables[$table] = array_values(array_filter(self::$tables[$table], static function (array $row) use ($where): bool {
            foreach ($where as $column => $value) {
                if (($row[$column] ?? null) != $value) {
                    return true;
                }
            }
            return false;
        }));
        return new ContentBuilderFakeStatement([]);
    }

    public static function beginTransaction(): bool
    {
        self::$snapshot = self::$tables;
        return true;
    }

    public static function commit(): bool
    {
        self::$snapshot = null;
        return true;
    }

    public static function rollback(): bool
    {
        if (self::$snapshot !== null) {
            self::$tables = self::$snapshot;
            self::$snapshot = null;
        }
        return true;
    }

    public static function lastInsertId(): string
    {
        return (string) self::$lastId;
    }

    public static function getTableColumns(string $table): array
    {
        return array_keys(self::$tables[$table][0] ?? [
            'id' => null, 'user_id' => null, 'action' => null, 'entity' => null,
            'entity_id' => null, 'ip' => null, 'user_agent' => null, 'details' => null,
        ]);
    }

    public static function query(string $query, array $params = []): ContentBuilderFakeStatement|false
    {
        if (preg_match('/FROM `([^`]+)` WHERE `schema_json` LIKE/', $query, $match)) {
            $needle = trim((string) ($params[0] ?? ''), '%');
            $count = 0;
            foreach (self::$tables[$match[1]] ?? [] as $row) {
                if (str_contains((string) ($row['schema_json'] ?? ''), $needle)) {
                    $count++;
                }
            }
            return new ContentBuilderFakeStatement([['total' => $count]]);
        }
        return false;
    }
}

require_once dirname(__DIR__, 2) . '/src/Tipi/Core/ContentBuilder/BlockType.php';
require_once dirname(__DIR__, 2) . '/src/Tipi/Core/ContentBuilder/TextBlock.php';
require_once dirname(__DIR__, 2) . '/src/Tipi/Core/ContentBuilder/ImageBlock.php';
require_once dirname(__DIR__, 2) . '/src/Tipi/Core/ContentBuilder/HeadingBlock.php';
require_once dirname(__DIR__, 2) . '/src/Tipi/Core/ContentBuilder/ButtonBlock.php';
require_once dirname(__DIR__, 2) . '/src/Tipi/Core/ContentBuilder/SpacerBlock.php';
require_once dirname(__DIR__, 2) . '/src/Tipi/Core/ContentBuilder/EmbedBlock.php';
require_once dirname(__DIR__, 2) . '/src/Tipi/Core/ContentBuilder/FaqBlock.php';
require_once dirname(__DIR__, 2) . '/src/Tipi/Core/ContentBuilder/WidgetRegistry.php';
require_once dirname(__DIR__, 2) . '/src/Tipi/Core/ContentBuilder/WidgetBlock.php';
require_once dirname(__DIR__, 2) . '/src/Tipi/Core/ContentBuilder/BlockRegistry.php';
require_once dirname(__DIR__, 2) . '/src/Tipi/Core/ContentBuilder/Document.php';
require_once dirname(__DIR__, 2) . '/src/Tipi/Core/ContentBuilder/Sanitizer.php';
require_once dirname(__DIR__, 2) . '/src/Tipi/Core/ContentBuilder/Renderer.php';
require_once dirname(__DIR__, 2) . '/src/Tipi/Core/ContentBuilder/MediaLibrary.php';
require_once dirname(__DIR__, 2) . '/sky/core/contentbuilder.php';

$_SESSION['tipi_admin_user_id'] = 7;

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

function documentWithText(string $text): array
{
    return ['rows' => [['columns' => [['width' => 12, 'blocks' => [['type' => 'text', 'content' => '<p>' . $text . '</p>']]]]]]];
}

ContentBuilder::saveDraft('page', 1, 0, [
    'mode' => 'builder',
    'profile' => 'bootstrap_5',
    'document' => documentWithText('Wersja 1'),
]);
expect(ContentBuilder::publishDraft('page', 1, 0) === 1, 'publikacja pierwszego szkicu');
expect(ContentBuilder::getState('page', 1)['version'] === 1, 'wersja 1 po publikacji');

ContentBuilder::saveDraft('page', 1, 1, [
    'mode' => 'builder',
    'profile' => 'bootstrap_5',
    'document' => documentWithText('Wersja 2'),
]);
expect(ContentBuilder::publishDraft('page', 1, 1) === 2, 'publikacja drugiego szkicu');
expect(str_contains(ContentBuilder::render('page', 1, ''), 'Wersja 2'), 'frontend renderuje wersje 2');

expect(ContentBuilder::rollback('page', 1, 1) === 3, 'rollback tworzy wersje 3');
$state = ContentBuilder::getState('page', 1);
expect($state['version'] === 3, 'wersja 3 po rollbacku');
expect(str_contains(ContentBuilder::render('page', 1, ''), 'Wersja 1'), 'frontend renderuje przywrocona wersje 1');
expect(count(ContentBuilder::getRevisions('page', 1)) === 3, 'historia zawiera trzy rewizje');
expect(count(Db::$tables['cms_content_drafts']) === 0, 'szkic zostal usuniety po publikacji');
expect(count(Db::$tables['cms_audit_log']) >= 3, 'audit zawiera publikacje i rollback');

$mediaRoot = sys_get_temp_dir() . '/tipicms-workflow-media-' . bin2hex(random_bytes(4));
$mediaDirectory = $mediaRoot . '/media/content/2026/06';
mkdir($mediaDirectory, 0775, true);
file_put_contents($mediaDirectory . '/used.jpg', 'used');
file_put_contents($mediaDirectory . '/unused.jpg', 'unused');
$mediaDocument = documentWithText('Media');
$mediaDocument['rows'][0]['columns'][0]['blocks'][] = ['type' => 'image', 'src' => '/media/content/2026/06/used.jpg'];
Db::$tables['cms_content_layouts'][0]['schema_json'] = json_encode($mediaDocument, JSON_UNESCAPED_SLASHES);
$library = new Tipi\Core\ContentBuilder\MediaLibrary($mediaRoot);
expect($library->usage('/media/content/2026/06/used.jpg')['count'] === 1, 'usage check znajduje uzywany obraz');
$blocked = false;
try {
    $library->delete('/media/content/2026/06/used.jpg');
} catch (RuntimeException) {
    $blocked = true;
}
expect($blocked && is_file($mediaDirectory . '/used.jpg'), 'uzywany obraz nie zostal usuniety');
expect($library->delete('/media/content/2026/06/unused.jpg')['deleted'], 'nieuzywany obraz zostal usuniety');
unlink($mediaDirectory . '/used.jpg');
rmdir($mediaDirectory);
rmdir(dirname($mediaDirectory));
rmdir(dirname($mediaDirectory, 2));
rmdir(dirname($mediaDirectory, 3));
rmdir($mediaRoot);

echo "Content Builder workflow smoke OK\n";
