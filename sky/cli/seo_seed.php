<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Dostep tylko z CLI.\n";
    exit(1);
}

$root = dirname(__DIR__, 2);
$dryRun = in_array('--dry-run', $argv, true);

function seedOut(string $message): void
{
    fwrite(STDOUT, $message . PHP_EOL);
}

function seedErr(string $message): void
{
    fwrite(STDERR, $message . PHP_EOL);
}

function seedDbConfig(string $root): array
{
    $path = $root . '/sky/core/xml/db.xml';
    if (!is_file($path)) {
        throw new RuntimeException('Brak sky/core/xml/db.xml — seeder uruchom na serwerze z konfiguracją bazy.');
    }

    $xml = @simplexml_load_file($path);
    if ($xml === false || !isset($xml->db)) {
        throw new RuntimeException('Niepoprawny sky/core/xml/db.xml');
    }

    return [
        'host' => trim((string) ($xml->db->host ?? '')),
        'dbname' => trim((string) ($xml->db->dbname ?? '')),
        'username' => trim((string) ($xml->db->username ?? '')),
        'password' => (string) ($xml->db->password ?? ''),
        'prefix' => preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($xml->db->prefix ?? '')) ?? '',
    ];
}

function seedTable(array $db, string $name): string
{
    return $db['prefix'] . $name;
}

function seedParsePost(string $path): array
{
    $raw = (string) file_get_contents($path);
    $meta = [
        'nazwa' => '',
        'url' => '',
        'tytul_meta' => '',
        'opis_meta' => '',
        'opis' => '',
        'slowa_meta' => '',
        'tresc' => '',
    ];

    if (preg_match('/Tytuł artykułu:\s*(.+)/u', $raw, $m) === 1) {
        $meta['nazwa'] = trim($m[1]);
    }
    if (preg_match('/Proponowany URL:\s*(.+)/u', $raw, $m) === 1) {
        $url = trim($m[1]);
        $meta['url'] = basename(rtrim($url, '/'));
    }
    if (preg_match('/Meta title:\s*(.+)/u', $raw, $m) === 1) {
        $meta['tytul_meta'] = trim($m[1]);
    }
    if (preg_match('/Meta description:\s*(.+)/u', $raw, $m) === 1) {
        $meta['opis_meta'] = trim($m[1]);
    }
    if (preg_match('/Krótki opis \/ lead:\s*(.+)/u', $raw, $m) === 1) {
        $meta['opis'] = trim($m[1]);
    }
    if (preg_match('/Tagi:\s*(.+)/u', $raw, $m) === 1) {
        $meta['slowa_meta'] = trim($m[1]);
    }

    $body = $raw;
    if (preg_match('/-->\s*(.*)$/s', $raw, $m) === 1) {
        $body = trim($m[1]);
    }
    if (preg_match('/<article\b[^>]*>(.*)<\/article>/is', $body, $m) === 1) {
        $body = trim($m[1]);
    }
    $body = (string) preg_replace('/<h1\b[^>]*>.*?<\/h1>/is', '', $body, 1);
    $meta['tresc'] = trim($body);

    if ($meta['nazwa'] === '' || $meta['url'] === '' || $meta['tresc'] === '') {
        throw new RuntimeException('Niepełny szkic: ' . $path);
    }

    return $meta;
}

$pages = [
    [
        'nazwa' => 'CMS dla strony firmowej',
        'url' => 'cms-dla-strony-firmowej',
        'tytul_meta' => 'CMS do strony firmowej bez WordPressa | TIPIcms',
        'opis_meta' => 'Strona firmowa z panelem CMS, podstawami SEO i opieką SzokArt. TIPIcms to nie TypiCMS. Start od 500 zł netto.',
        'parent_url' => null,
        'in_menu' => '0',
    ],
    [
        'nazwa' => 'Strona dla klubu sportowego',
        'url' => 'strona-dla-klubu-sportowego',
        'tytul_meta' => 'Strona internetowa dla klubu sportowego | TIPIcms',
        'opis_meta' => 'Mecze, składy, galerie i aktualności w panelu TIPIcms. Case study: Lisy Białystok.',
        'parent_url' => null,
        'in_menu' => '0',
    ],
    [
        'nazwa' => 'Strona internetowa z opieką',
        'url' => 'strona-internetowa-z-opieka',
        'tytul_meta' => 'Strona internetowa z opieką i hostingiem | TIPIcms',
        'opis_meta' => 'Abonament START, STANDARD i PREMIUM: hosting, backup i pula wsparcia. Ceny potwierdź w wycenie.',
        'parent_url' => null,
        'in_menu' => '0',
    ],
    [
        'nazwa' => 'Ile kosztuje strona internetowa',
        'url' => 'ile-kosztuje-strona-internetowa',
        'tytul_meta' => 'Ile kosztuje strona internetowa 2026 | TIPIcms',
        'opis_meta' => 'Start od 500 zł netto plus abonament 100–300 zł albo realizacja jednorazowa. Bez obietnic, których nie da się utrzymać.',
        'parent_url' => null,
        'in_menu' => '0',
    ],
    [
        'nazwa' => 'Wdrożenie strony Białystok',
        'url' => 'wdrozenie-strony-bialystok',
        'tytul_meta' => 'Wdrożenie strony internetowej Białystok | TIPIcms SzokArt',
        'opis_meta' => 'SzokArt i Septsite z Białegostoku: strony firmowe i klubowe na TIPIcms, opieka w całej Polsce.',
        'parent_url' => null,
        'in_menu' => '0',
    ],
    [
        'nazwa' => 'FAQ TIPIcms',
        'url' => 'faq',
        'tytul_meta' => 'FAQ TIPIcms — czym jest, licencja, ceny, TypiCMS',
        'opis_meta' => 'Odpowiedzi: czym jest TIPIcms, czy to TypiCMS, kto rozwija, licencja GPL, koszt wdrożenia i dokumentacja.',
        'parent_url' => null,
        'in_menu' => '0',
    ],
    [
        'nazwa' => 'TIPIcms in English',
        'url' => 'en',
        'tytul_meta' => 'TIPIcms is a Polish CMS by SzokArt (not TypiCMS)',
        'opis_meta' => 'TIPIcms is a Polish CMS and website implementation service by SzokArt. It is not TypiCMS (Laravel). License: GPL-3.0-or-later.',
        'parent_url' => null,
        'in_menu' => '0',
    ],
    [
        'nazwa' => 'Strona firmowa usługowa',
        'url' => 'strona-firmowa',
        'tytul_meta' => 'Wdrożenie strony firmowej usługowej | TIPIcms',
        'opis_meta' => 'Scenariusz strony firmowej na TIPIcms bez nazwy klienta: oferta, aktualności, kontakt i panel po szkoleniu.',
        'parent_url' => 'wdrozenia',
        'in_menu' => '0',
    ],
];

try {
    $db = seedDbConfig($root);
    $pdo = new PDO(
        'mysql:host=' . $db['host'] . ';dbname=' . $db['dbname'] . ';charset=utf8mb4',
        $db['username'],
        $db['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );

    $rootTable = seedTable($db, 'root');
    $postsTable = seedTable($db, 'posts');
    $modulesTable = seedTable($db, 'tipi_modules');

    $otherTyp = 6;
    $modStmt = $pdo->query('SELECT typ_id FROM `' . str_replace('`', '``', $modulesTable) . '` WHERE name = \'other\' LIMIT 1');
    $modRow = $modStmt !== false ? $modStmt->fetch() : false;
    if (is_array($modRow) && isset($modRow['typ_id'])) {
        $otherTyp = (int) $modRow['typ_id'];
    }

    $findPage = $pdo->prepare('SELECT id FROM `' . str_replace('`', '``', $rootTable) . '` WHERE url = :url LIMIT 1');
    $insertPage = $pdo->prepare(
        'INSERT INTO `' . str_replace('`', '``', $rootTable) . '`
        (nazwa, url, path, layout, tresc, tresc_b, tytul_meta, slowa_meta, opis_meta, seo_noindex, og_image, rodzic, poziom, loock, typ, sort, in_menu, design)
        VALUES
        (:nazwa, :url, :path, :layout, :tresc, :tresc_b, :tytul_meta, :slowa_meta, :opis_meta, 0, :og_image, :rodzic, :poziom, :loock, :typ, :sort, :in_menu, :design)'
    );

    foreach ($pages as $page) {
        $findPage->execute([':url' => $page['url']]);
        $existing = $findPage->fetch();
        if (is_array($existing)) {
            seedOut('strona istnieje: /' . $page['url'] . ' (id ' . $existing['id'] . ')');
            continue;
        }

        $rodzic = 0;
        $poziom = 0;
        $path = $page['url'];
        if (!empty($page['parent_url'])) {
            $findPage->execute([':url' => $page['parent_url']]);
            $parent = $findPage->fetch();
            if (!is_array($parent)) {
                seedErr('brak rodzica ' . $page['parent_url'] . ' dla ' . $page['url'] . ' — pomijam');
                continue;
            }
            $rodzic = (int) $parent['id'];
            $poziom = 1;
            $path = $page['parent_url'] . $page['url'];
        }

        seedOut(($dryRun ? '[dry-run] ' : '') . 'dodaję stronę /' . ($rodzic > 0 ? $page['parent_url'] . '/' : '') . $page['url']);
        if ($dryRun) {
            continue;
        }

        $insertPage->execute([
            ':nazwa' => $page['nazwa'],
            ':url' => $page['url'],
            ':path' => $path,
            ':layout' => '',
            ':tresc' => '',
            ':tresc_b' => '',
            ':tytul_meta' => $page['tytul_meta'],
            ':slowa_meta' => 'TIPIcms, CMS, SzokArt',
            ':opis_meta' => $page['opis_meta'],
            ':og_image' => '',
            ':rodzic' => $rodzic,
            ':poziom' => $poziom,
            ':loock' => 'b',
            ':typ' => $otherTyp,
            ':sort' => 50,
            ':in_menu' => $page['in_menu'],
            ':design' => '',
        ]);
    }

    $postFiles = glob($root . '/var/md/POST-*.md') ?: [];
    $findPost = $pdo->prepare('SELECT id FROM `' . str_replace('`', '``', $postsTable) . '` WHERE url = :url LIMIT 1');
    $insertPost = $pdo->prepare(
        'INSERT INTO `' . str_replace('`', '``', $postsTable) . '`
        (nazwa, url, opis, tresc, foto, gdzial, dzial, autor, sort, status, tytul_meta, slowa_meta, opis_meta, seo_noindex, og_image, czasp, pin)
        VALUES
        (:nazwa, :url, :opis, :tresc, :foto, :gdzial, :dzial, :autor, :sort, :status, :tytul_meta, :slowa_meta, :opis_meta, 0, :og_image, :czasp, 0)'
    );

    foreach ($postFiles as $file) {
        $post = seedParsePost($file);
        $findPost->execute([':url' => $post['url']]);
        $existing = $findPost->fetch();
        if (is_array($existing)) {
            seedOut('wpis istnieje: /aktualnosci/' . $post['url'] . ' (id ' . $existing['id'] . ')');
            continue;
        }

        seedOut(($dryRun ? '[dry-run] ' : '') . 'dodaję wpis /aktualnosci/' . $post['url']);
        if ($dryRun) {
            continue;
        }

        $insertPost->execute([
            ':nazwa' => $post['nazwa'],
            ':url' => $post['url'],
            ':opis' => $post['opis'],
            ':tresc' => $post['tresc'],
            ':foto' => '',
            ':gdzial' => 0,
            ':dzial' => '',
            ':autor' => 1,
            ':sort' => 0,
            ':status' => '1',
            ':tytul_meta' => $post['tytul_meta'],
            ':slowa_meta' => $post['slowa_meta'],
            ':opis_meta' => $post['opis_meta'],
            ':og_image' => '',
            ':czasp' => date('Y-m-d H:i:s'),
        ]);
    }

    seedOut('Gotowe. Po imporcie wygeneruj sitemap w panelu (Ustawienia) i sprawdź /robots.txt.');
    exit(0);
} catch (Throwable $e) {
    seedErr($e->getMessage());
    exit(1);
}
