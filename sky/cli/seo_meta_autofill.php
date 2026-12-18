<?php

declare(strict_types=1);

/**
 * Audytuje i uzupełnia meta title oraz meta description dla opublikowanych
 * stron i wpisów. Domyślnie działa wyłącznie w trybie podglądu.
 *
 * Użycie:
 *   php sky/cli/seo_meta_autofill.php
 *   php sky/cli/seo_meta_autofill.php --apply
 *   php sky/cli/seo_meta_autofill.php --profile=tipicms --apply
 *   php sky/cli/seo_meta_autofill.php --apply --overwrite
 */

require_once __DIR__ . '/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Dostęp tylko z CLI.\n";
    exit(1);
}

const SEO_TITLE_MIN_LENGTH = 30;
const SEO_TITLE_MAX_LENGTH = 60;
const SEO_DESCRIPTION_MIN_LENGTH = 70;
const SEO_DESCRIPTION_MAX_LENGTH = 160;

$apply = in_array('--apply', $argv, true);
$overwrite = in_array('--overwrite', $argv, true);
$profile = 'generic';
foreach ($argv as $argument) {
    if (str_starts_with($argument, '--profile=')) {
        $profile = substr($argument, strlen('--profile='));
    }
}

if (in_array('--help', $argv, true) || in_array('-h', $argv, true)) {
    echo "Użycie: php sky/cli/seo_meta_autofill.php [--apply] [--overwrite] [--profile=tipicms]\n\n";
    echo "Bez --apply skrypt tylko pokazuje proponowane zmiany.\n";
    echo "--apply zapisuje wyłącznie puste lub słabe meta.\n";
    echo "--overwrite pozwala zastąpić także poprawne istniejące meta.\n";
    echo "--profile=tipicms stosuje zatwierdzony zestaw sprzedażowych meta dla kluczowych stron produktu.\n";
    exit(0);
}

if (!in_array($profile, ['generic', 'tipicms'], true)) {
    fwrite(STDERR, "Nieznany profil. Dostępne: generic, tipicms.\n");
    exit(1);
}

/** @return array{host: string, dbname: string, username: string, password: string, prefix: string} */
function seoDatabaseConfig(string $projectRoot): array
{
    $path = $projectRoot . '/sky/core/xml/db.xml';
    if (!is_file($path)) {
        throw new RuntimeException('Brak pliku sky/core/xml/db.xml. Uruchom skrypt na serwerze z konfiguracją bazy.');
    }

    $xml = @simplexml_load_file($path);
    if ($xml === false || !isset($xml->db)) {
        throw new RuntimeException('Nie można odczytać konfiguracji bazy danych.');
    }

    return [
        'host' => trim((string) ($xml->db->host ?? '')),
        'dbname' => trim((string) ($xml->db->dbname ?? '')),
        'username' => trim((string) ($xml->db->username ?? '')),
        'password' => (string) ($xml->db->password ?? ''),
        'prefix' => (string) (preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($xml->db->prefix ?? '')) ?? ''),
    ];
}

function seoIdentifier(string $value): string
{
    return '`' . str_replace('`', '``', $value) . '`';
}

function seoTableExists(PDO $pdo, string $table): bool
{
    $statement = $pdo->prepare(
        'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table LIMIT 1'
    );
    $statement->execute([':table' => $table]);

    return $statement->fetchColumn() !== false;
}

function seoHomePageId(PDO $pdo, string $settingsTable, string $legacySettingsTable, string $rootTable): int
{
    $homeValue = '';
    if (seoTableExists($pdo, $settingsTable)) {
        $statement = $pdo->prepare(
            'SELECT `value` FROM ' . seoIdentifier($settingsTable)
            . " WHERE `scope` = 'core' AND `key` = 'home_site' LIMIT 1"
        );
        $statement->execute();
        $homeValue = trim((string) ($statement->fetchColumn() ?: ''));
    }

    if ($homeValue === '' && seoTableExists($pdo, $legacySettingsTable)) {
        $statement = $pdo->prepare(
            'SELECT `value` FROM ' . seoIdentifier($legacySettingsTable) . " WHERE `name` = 'home_site' LIMIT 1"
        );
        $statement->execute();
        $homeValue = trim((string) ($statement->fetchColumn() ?: ''));
    }

    if ($homeValue === '') {
        return 0;
    }
    if (ctype_digit($homeValue)) {
        return (int) $homeValue;
    }

    $statement = $pdo->prepare('SELECT `id` FROM ' . seoIdentifier($rootTable) . ' WHERE `url` = :url LIMIT 1');
    $statement->execute([':url' => $homeValue]);

    return (int) ($statement->fetchColumn() ?: 0);
}

/** @return array<string, bool> */
function seoColumns(PDO $pdo, string $table): array
{
    $statement = $pdo->prepare(
        'SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table'
    );
    $statement->execute([':table' => $table]);
    $columns = [];
    foreach ($statement->fetchAll(PDO::FETCH_COLUMN) as $column) {
        $columns[(string) $column] = true;
    }

    return $columns;
}

function seoPlainText(string $value): string
{
    $value = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $value = preg_replace('/\s+/u', ' ', $value) ?? '';

    return trim($value, " \t\n\r\0\x0B-–—|,.;:");
}

function seoLength(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function seoCut(string $value, int $maximum): string
{
    if (seoLength($value) <= $maximum) {
        return $value;
    }

    $slice = function_exists('mb_substr')
        ? mb_substr($value, 0, $maximum - 1, 'UTF-8')
        : substr($value, 0, $maximum - 1);
    $lastSpace = function_exists('mb_strrpos') ? mb_strrpos($slice, ' ', 0, 'UTF-8') : strrpos($slice, ' ');

    if ($lastSpace !== false && $lastSpace > (int) ($maximum * 0.55)) {
        $slice = function_exists('mb_substr') ? mb_substr($slice, 0, $lastSpace, 'UTF-8') : substr($slice, 0, $lastSpace);
    }

    return rtrim($slice, " \t\n\r\0\x0B,.;:") . '…';
}

function seoTitleIsGood(string $value): bool
{
    $length = seoLength(seoPlainText($value));

    return $length >= SEO_TITLE_MIN_LENGTH && $length <= SEO_TITLE_MAX_LENGTH;
}

function seoDescriptionIsGood(string $value): bool
{
    $length = seoLength(seoPlainText($value));

    return $length >= SEO_DESCRIPTION_MIN_LENGTH && $length <= SEO_DESCRIPTION_MAX_LENGTH;
}

function seoBuildTitle(string $name, string $siteName): string
{
    $name = seoPlainText($name);
    $siteName = seoPlainText($siteName);
    $suffix = $siteName === '' ? '' : ' | ' . $siteName;

    if ($name === '') {
        return seoCut($siteName, SEO_TITLE_MAX_LENGTH);
    }

    if (seoLength($name . $suffix) <= SEO_TITLE_MAX_LENGTH) {
        return $name . $suffix;
    }

    return seoCut($name, SEO_TITLE_MAX_LENGTH);
}

function seoBuildDescription(string $lead, string $content, string $name): string
{
    $source = seoPlainText($lead);
    if (seoLength($source) < SEO_DESCRIPTION_MIN_LENGTH) {
        $source = seoPlainText($content);
    }
    if ($source === '') {
        $source = seoPlainText($name);
    }

    // Pierwsze pełne zdanie jest zwykle najbliższe intencji danej podstrony.
    if (preg_match('/^(.{70,220}?[.!?])(?:\s|$)/u', $source, $matches) === 1) {
        $source = $matches[1];
    }

    if (seoLength($source) < SEO_DESCRIPTION_MIN_LENGTH) {
        return '';
    }

    return seoCut($source, SEO_DESCRIPTION_MAX_LENGTH);
}

/**
 * Meta dla stron o wysokiej intencji zakupu produktu TIPIcms.
 *
 * @return array{title: string, description: string}|null
 */
function seoTipicmsMeta(string $url): ?array
{
    $meta = [
        'index' => [
            'title' => 'TIPIcms – strony firmowe z CMS, SEO i opieką | SzokArt',
            'description' => 'Tworzymy szybkie strony firmowe z panelem TIPIcms. Wdrożenie, SEO techniczne, hosting i opieka w jednym. Zapytaj o wycenę projektu.',
        ],
        'cms-dla-strony-firmowej' => [
            'title' => 'CMS dla strony firmowej bez WordPressa | TIPIcms',
            'description' => 'Zyskaj prosty CMS do samodzielnej edycji strony firmowej. TIPIcms łączy wygodny panel, SEO techniczne i opiekę SzokArt po wdrożeniu.',
        ],
        'strona-dla-klubu-sportowego' => [
            'title' => 'Strona dla klubu sportowego z CMS | TIPIcms',
            'description' => 'Aktualności, mecze, składy, terminarz i galerie w jednym panelu. Zamów stronę klubu sportowego na TIPIcms, gotową do regularnej publikacji.',
        ],
        'strona-internetowa-z-opieka' => [
            'title' => 'Strona internetowa z hostingiem i opieką | TIPIcms',
            'description' => 'Wdrożenie strony firmowej, hosting, backupy, aktualizacje i wsparcie techniczne w jednym modelu. Wybierz pakiet TIPIcms dopasowany do firmy.',
        ],
        'ile-kosztuje-strona-internetowa' => [
            'title' => 'Ile kosztuje strona internetowa? Wycena | TIPIcms',
            'description' => 'Sprawdź, co wpływa na koszt strony firmowej: zakres, treści, CMS, SEO, hosting i opieka. Otrzymaj konkretną wycenę wdrożenia TIPIcms.',
        ],
        'wdrozenie-strony-bialystok' => [
            'title' => 'Strony internetowe Białystok – wdrożenia | TIPIcms',
            'description' => 'Projektujemy i wdrażamy strony firmowe oraz klubowe w Białymstoku i zdalnie. TIPIcms: prosty CMS, SEO techniczne i dalsza opieka SzokArt.',
        ],
        'mozliwosci' => [
            'title' => 'Funkcje TIPIcms: CMS, SEO, galerie i moduły',
            'description' => 'Poznaj funkcje TIPIcms: strony, aktualności, galerie, Content Builder, SEO, API i moduły dedykowane. Wybierz CMS, który rośnie razem z firmą.',
        ],
        'content-builder' => [
            'title' => 'Content Builder – edycja stron bez kodu | TIPIcms',
            'description' => 'Buduj podstrony z gotowych sekcji, CTA, FAQ i bloków treści bez ręcznej edycji HTML. Content Builder TIPIcms przyspiesza publikację i utrzymuje spójność.',
        ],
        'wdrozenia' => [
            'title' => 'Wdrożenia stron na TIPIcms – realizacje SzokArt',
            'description' => 'Zobacz przykłady wdrożeń TIPIcms dla firm, organizacji i klubów. Łączymy czytelny projekt, panel CMS, SEO techniczne i opiekę po starcie.',
        ],
        'lisy-bialystok' => [
            'title' => 'Strona klubu sportowego – Lisy Białystok | TIPIcms',
            'description' => 'Case study strony klubu sportowego na TIPIcms: aktualności, terminarz, mecze, zawodnicy i galerie zarządzane w jednym panelu redakcyjnym.',
        ],
        'anvijoga' => [
            'title' => 'Strona zajęć i warsztatów – Anvijoga | TIPIcms',
            'description' => 'Case study wdrożenia strony usługowej na TIPIcms. Oferta, wydarzenia, formularze, galerie i prosta aktualizacja treści po stronie klienta.',
        ],
        'dokumentacja' => [
            'title' => 'Dokumentacja TIPIcms – CMS, SEO i Content Builder',
            'description' => 'Instrukcje obsługi TIPIcms: strony, aktualności, Content Builder, galerie, SEO, API i moduły. Poznaj możliwości systemu przed wdrożeniem.',
        ],
        'kontakt' => [
            'title' => 'Wycena strony firmowej i wdrożenia CMS | SzokArt',
            'description' => 'Planujesz stronę firmową, migrację treści lub rozwój serwisu? Napisz do SzokArt i otrzymaj wycenę wdrożenia TIPIcms z SEO i opieką techniczną.',
        ],
        'faq' => [
            'title' => 'FAQ TIPIcms – ceny, CMS, SEO i wdrożenie strony',
            'description' => 'Odpowiedzi na pytania o TIPIcms: funkcje CMS, koszty wdrożenia, SEO, opiekę techniczną, licencję i różnice względem innych systemów.',
        ],
    ];

    return $meta[$url] ?? null;
}

/** @return list<array<string, mixed>> */
function seoRows(PDO $pdo, string $table, bool $posts, array $columns): array
{
    $noindex = isset($columns['seo_noindex']) ? ' AND COALESCE(`seo_noindex`, 0) = 0' : '';
    $where = $posts ? "WHERE `status` = '1'" . $noindex : 'WHERE 1 = 1' . $noindex;
    $content = $posts ? '`opis`, `tresc`' : "'' AS `opis`, `tresc`";
    $sql = 'SELECT `id`, `nazwa`, `url`, `tytul_meta`, `opis_meta`, ' . $content
        . ' FROM ' . seoIdentifier($table) . ' ' . $where . ' ORDER BY `id` ASC';

    $statement = $pdo->query($sql);

    return $statement === false ? [] : $statement->fetchAll(PDO::FETCH_ASSOC);
}

/** @return array{title: string, description: string, title_change: bool, description_change: bool} */
function seoProposal(array $row, string $siteName, bool $overwrite, string $profile, int $homePageId): array
{
    $currentTitle = seoPlainText((string) ($row['tytul_meta'] ?? ''));
    $currentDescription = seoPlainText((string) ($row['opis_meta'] ?? ''));
    $isHomePage = $homePageId > 0 && (int) ($row['id'] ?? 0) === $homePageId;
    $curated = $profile === 'tipicms'
        ? seoTipicmsMeta($isHomePage ? 'index' : (string) ($row['url'] ?? ''))
        : null;
    $proposedTitle = $curated['title'] ?? seoBuildTitle((string) ($row['nazwa'] ?? ''), $siteName);
    $proposedDescription = $curated['description'] ?? seoBuildDescription(
            (string) ($row['opis'] ?? ''),
            (string) ($row['tresc'] ?? ''),
            (string) ($row['nazwa'] ?? '')
        );

    $titleChange = $proposedTitle !== '' && ($overwrite || $curated !== null || !seoTitleIsGood($currentTitle));
    $descriptionChange = $proposedDescription !== '' && ($overwrite || $curated !== null || !seoDescriptionIsGood($currentDescription));

    return [
        'title' => $titleChange ? $proposedTitle : $currentTitle,
        'description' => $descriptionChange ? $proposedDescription : $currentDescription,
        'title_change' => $titleChange && $proposedTitle !== $currentTitle,
        'description_change' => $descriptionChange && $proposedDescription !== $currentDescription,
    ];
}

/** @return array{pages: int, posts: int, changed: int, skipped: int} */
function seoProcess(PDO $pdo, string $table, string $label, bool $posts, string $siteName, bool $apply, bool $overwrite, string $profile, int $homePageId): array
{
    if (!seoTableExists($pdo, $table)) {
        throw new RuntimeException('Nie znaleziono tabeli ' . $table . '.');
    }

    $columns = seoColumns($pdo, $table);
    foreach (['id', 'nazwa', 'url', 'tytul_meta', 'opis_meta', 'tresc'] as $requiredColumn) {
        if (!isset($columns[$requiredColumn])) {
            throw new RuntimeException('Tabela ' . $table . ' nie zawiera wymaganej kolumny ' . $requiredColumn . '.');
        }
    }
    if ($posts && (!isset($columns['status']) || !isset($columns['opis']))) {
        throw new RuntimeException('Tabela ' . $table . ' nie ma pełnego schematu wpisów.');
    }

    $rows = seoRows($pdo, $table, $posts, $columns);
    $update = $pdo->prepare(
        'UPDATE ' . seoIdentifier($table) . ' SET `tytul_meta` = :title, `opis_meta` = :description WHERE `id` = :id'
    );
    $changed = 0;
    $skipped = 0;

    foreach ($rows as $row) {
        $proposal = seoProposal($row, $siteName, $overwrite, $profile, $posts ? 0 : $homePageId);
        if (!$proposal['title_change'] && !$proposal['description_change']) {
            ++$skipped;
            continue;
        }

        $kind = $posts ? 'wpis' : 'strona';
        echo sprintf(
            "%s %s #%d /%s\n  title: %s\n  opis: %s\n",
            $apply ? 'Zapis' : 'Podgląd',
            $kind,
            (int) $row['id'],
            (string) $row['url'],
            $proposal['title'],
            $proposal['description']
        );

        if ($apply) {
            $update->execute([
                ':title' => $proposal['title'],
                ':description' => $proposal['description'],
                ':id' => (int) $row['id'],
            ]);
        }
        ++$changed;
    }

    echo sprintf("%s: sprawdzono %d, do zmiany %d, pominięto %d.\n", $label, count($rows), $changed, $skipped);

    return [
        'pages' => $posts ? 0 : count($rows),
        'posts' => $posts ? count($rows) : 0,
        'changed' => $changed,
        'skipped' => $skipped,
    ];
}

try {
    $projectRoot = dirname(__DIR__, 2);
    $db = seoDatabaseConfig($projectRoot);
    $pdo = new PDO(
        'mysql:host=' . $db['host'] . ';dbname=' . $db['dbname'] . ';charset=utf8mb4',
        $db['username'],
        $db['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );

    $rootTable = $db['prefix'] . 'root';
    $postsTable = $db['prefix'] . 'posts';
    $legacySettingsTable = $db['prefix'] . 'sky';
    // Nazwa marki jest opcjonalna: nie wolno narzucać TIPIcms na strony klientów.
    $siteName = '';
    $settingsTable = $db['prefix'] . 'cms_settings';
    if (seoTableExists($pdo, $settingsTable)) {
        $siteNameStatement = $pdo->prepare(
            'SELECT `value` FROM ' . seoIdentifier($settingsTable)
            . " WHERE `scope` = 'core' AND `key` IN ('site_name', 'name_site')"
            . ' ORDER BY FIELD(`key`, \'site_name\', \'name_site\') LIMIT 1'
        );
        $siteNameStatement->execute();
        $siteName = seoPlainText((string) ($siteNameStatement->fetchColumn() ?: ''));
    }
    if ($profile === 'tipicms') {
        $siteName = 'TIPIcms';
    }
    $homePageId = seoHomePageId($pdo, $settingsTable, $legacySettingsTable, $rootTable);

    if ($apply) {
        $pdo->beginTransaction();
    }

    $pages = seoProcess($pdo, $rootTable, 'Strony', false, $siteName, $apply, $overwrite, $profile, $homePageId);
    $posts = seoProcess($pdo, $postsTable, 'Wpisy', true, $siteName, $apply, $overwrite, $profile, $homePageId);

    if ($apply) {
        $pdo->commit();
    }

    $changed = $pages['changed'] + $posts['changed'];
    echo $apply
        ? "Gotowe. Zapisano {$changed} propozycji. Wyczyść cache i odśwież sitemapę.\n"
        : "Nic nie zostało zapisane. Po kontroli uruchom ponownie z parametrem --apply.\n";
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    fwrite(STDERR, 'Błąd: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
