<?php
declare(strict_types=1);

/**
 * TIPIcmsInstaller
 * Tworzy schemat bazy danych, wstawia dane domyślne i zapisuje konfigurację.
 */

define('ROOT_DIR', dirname(__FILE__) . '/');
require_once ROOT_DIR . 'sky/core/admin_url.php';
require_once ROOT_DIR . 'src/Tipi/Cache/CachePrefix.php';

$sky = [];
require ROOT_DIR . 'sky/sky.php';

// Blokada ponownej instalacji
$lockFile = ROOT_DIR . '.installed';
if (file_exists($lockFile)) {
    http_response_code(403);
    die('<html><body style="font-family:sans-serif;padding:40px"><h2>System jest już zainstalowany.</h2><p>Aby uruchomić instalację ponownie usuń plik <code>.installed</code> z katalogu głównego.</p></body></html>');
}

// Starsze instalacje nie mają pliku .installed: baza z kontem administratora
// również blokuje instalator (inaczej można by przejąć działający serwis).
if (hasExistingAdmin(ROOT_DIR . 'sky/core/xml/db.xml')) {
    http_response_code(403);
    die('<html><body style="font-family:sans-serif;padding:40px"><h2>System jest już zainstalowany.</h2><p>W skonfigurowanej bazie istnieje konto administratora.</p></body></html>');
}

function hasExistingAdmin(string $dbConfigPath): bool
{
    $xml = is_file($dbConfigPath) ? @simplexml_load_file($dbConfigPath) : false;
    if ($xml === false || !isset($xml->db->dbname) || trim((string) $xml->db->dbname) === '') {
        return false;
    }

    try {
        $port = isset($xml->db->port) ? (int) $xml->db->port : 3306;
        $pdo = new PDO(
            'mysql:host=' . $xml->db->host . ';port=' . $port . ';dbname=' . $xml->db->dbname,
            (string) $xml->db->username,
            (string) $xml->db->password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]
        );
        $result = $pdo->query('SELECT 1 FROM `' . str_replace('`', '', (string) ($xml->db->prefix ?? '')) . 'users` LIMIT 1');

        return $result !== false && $result->fetchColumn() !== false;
    } catch (Throwable $e) {
        return false;
    }
}

// Sesja CSRF
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['install_csrf'])) {
    $_SESSION['install_csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['install_csrf'];

$errors = [];
$step   = 'form';

// ─── Odczyt bieżących wartości z db.xml (podpowiedź dla formularza) ──────────
$xmlPath     = ROOT_DIR . 'sky/core/xml/db.xml';
$xmlDefaults = ['host' => 'localhost', 'dbname' => '', 'username' => ''];
if (file_exists($xmlPath)) {
    $xml = @simplexml_load_file($xmlPath);
    if ($xml) {
        $xmlDefaults['host']     = (string) $xml->db->host;
        $xmlDefaults['dbname']   = (string) $xml->db->dbname;
        $xmlDefaults['username'] = (string) $xml->db->username;
    }
}

$siteConfigPath = ROOT_DIR . 'sky/core/xml/site.xml';
$siteDefaults = [
    'site_name' => '',
    'base_url' => detectBaseUrl(),
    'admin_slug' => tipi_admin_slug(),
    'cache_prefix' => '',
];
if (file_exists($siteConfigPath)) {
    $siteXml = @simplexml_load_file($siteConfigPath);
    if ($siteXml) {
        $siteDefaults['site_name'] = (string) ($siteXml->site_name ?? '');
        $siteDefaults['base_url'] = rtrim((string) ($siteXml->base_url ?? $siteDefaults['base_url']), '/');
        $siteDefaults['admin_slug'] = tipi_normalize_admin_slug((string) ($siteXml->admin_slug ?? $siteDefaults['admin_slug']));
        $siteDefaults['cache_prefix'] = (string) ($siteXml->cache_prefix ?? '');
    }
}
$environmentChecks = getInstallEnvironmentChecks();

// ─── Obsługa POST ─────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) {
        $errors[] = 'Błąd bezpieczeństwa – odśwież stronę i spróbuj ponownie.';
    } else {
        $dbHost     = trim($_POST['db_host']     ?? 'localhost');
        $dbName     = trim($_POST['db_name']     ?? '');
        $dbUser     = trim($_POST['db_user']     ?? '');
        $dbPass     =      $_POST['db_pass']     ?? '';
        $siteName   = trim($_POST['site_name']   ?? '');
        $baseUrl    = normalizeBaseUrl(trim($_POST['base_url'] ?? ''));
        $adminSlug  = trim($_POST['admin_slug']  ?? 'tipiadmin');
        $cachePrefix = trim($_POST['cache_prefix'] ?? '');
        $adminName  = trim($_POST['admin_name']  ?? '');
        $adminEmail = trim($_POST['admin_email'] ?? '');
        $adminPass  =      $_POST['admin_pass']  ?? '';
        $adminPass2 =      $_POST['admin_pass2'] ?? '';

        if ($dbName   === '') $errors[] = 'Podaj nazwę bazy danych.';
        if ($dbUser   === '') $errors[] = 'Podaj użytkownika bazy danych.';
        if ($adminName === '') $errors[] = 'Podaj login administratora.';
        if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL))
            $errors[] = 'Podaj poprawny adres e-mail administratora.';
        if (strlen($adminPass) < 8)
            $errors[] = 'Hasło administratora musi mieć co najmniej 8 znaków.';
        if ($adminPass !== $adminPass2)
            $errors[] = 'Hasła administratora nie są zgodne.';

        if ($siteName === '') {
            $errors[] = 'Podaj nazwe strony.';
        }
        if ($baseUrl === '' || !isValidBaseUrl($baseUrl)) {
            $errors[] = 'Podaj poprawny adres strony z http:// albo https://.';
        }
        if ($adminSlug === '' || preg_match('/^[A-Za-z0-9_-]+$/', $adminSlug) !== 1) {
            $errors[] = 'Slug panelu moze zawierac tylko litery, cyfry, myslnik i podkreslenie.';
        }
        if ($cachePrefix !== '' && \Tipi\Cache\CachePrefix::normalizeOverride($cachePrefix) === '') {
            $errors[] = 'Prefiks cache moze miec do 120 znakow: litery, cyfry, kropka, podkreslenie, myslnik i dwukropek.';
        }
        foreach ($environmentChecks as $check) {
            if (!empty($check['required']) && empty($check['ok'])) {
                $errors[] = 'Srodowisko: ' . $check['label'] . ' - ' . $check['detail'];
            }
        }

        $pdo = null;
        if (empty($errors)) {
            try {
                $pdo = new PDO(
                    "mysql:host={$dbHost};charset=utf8mb4",
                    $dbUser,
                    $dbPass,
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                );
                $safeDb = str_replace('`', '', $dbName);
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$safeDb}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo->exec("USE `{$safeDb}`");
            } catch (PDOException $e) {
                $errors[] = 'Nie można połączyć z bazą danych: ' . htmlspecialchars($e->getMessage());
            }
        }

        if (empty($errors) && $pdo !== null) {
            $sqlErrors = installSchema($pdo);
            if (!empty($sqlErrors)) {
                $errors = array_merge($errors, $sqlErrors);
            }
        }

        if (empty($errors) && $pdo !== null) {
            insertDefaults($pdo, $adminName, $adminEmail, $adminPass, $siteName, $baseUrl, $adminSlug);
            try {
                writeDbXml($dbHost, $dbName, $dbUser, $dbPass);
                writeSiteXml($siteName, $baseUrl, $adminSlug, $cachePrefix);
                if (@file_put_contents($lockFile, date('Y-m-d H:i:s') . ' – installed') === false) {
                    throw new RuntimeException('Nie można zapisać pliku blokady .installed.');
                }
                $sky['sky']['base_url'] = $baseUrl;
                $sky['sky']['admin_slug'] = $adminSlug;
                $step = 'success';
                unset($_SESSION['install_csrf']);
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
        }
    }
}

// ─── Schemat SQL ──────────────────────────────────────────────────────────────
function installSchema(PDO $pdo): array
{
    $errors = [];
    foreach (getSchema() as $sql) {
        try {
            $pdo->exec($sql);
        } catch (PDOException $e) {
            $errors[] = 'SQL błąd: ' . htmlspecialchars($e->getMessage())
                . ' <small>[' . htmlspecialchars(substr(preg_replace('/\s+/', ' ', $sql), 0, 80)) . '…]</small>';
        }
    }
    return $errors;
}

// ─── Dane domyślne ────────────────────────────────────────────────────────────
function insertDefaults(PDO $pdo, string $adminName, string $adminEmail, string $adminPass, string $configuredSiteName = '', string $configuredBaseUrl = '', string $configuredAdminSlug = 'tipiadmin'): void
{
    // Typy modułów - kompatybilne ze strukturą SQL projektu referencyjnego.
    // ID modułów admina (dashboard/sites/settings/users...) zostają jak w oryginale,
  // a moduły dodatkowe mają osobny zakres, żeby uniknąć kolizji.
    if (false) {
    $pdo->exec("INSERT IGNORE INTO `typ`
        (id, name, menu, ver, status, view, icon, submenu, in_amenu, typsite)
        VALUES
        (1,   'text',             'Strona z treścią',     '1.0.0', '1', 0, '',             '', 0,    1),
        (2,   'contact',          'Kontakt',              '1.0.0', '1', 0, '',             '', 0,    1),
        (3,   'gallery',          'Galeria',              '1.0.0', '1', 2, 'fa-image',     '[{\"name\":\"Menadżer Albumów\",\"url\":\"\"},{\"name\":\"Dodaj Album\",\"url\":\"new\",\"icon\":\"fa-plus\",\"color\":\"green\"}]', 40, 1),
        (4,   'posts',            'Artykuły',             '1.0.0', '1', 2, 'fa-edit',      '[{\"name\":\"Menadżer Artykułów\",\"url\":\"\"},{\"name\":\"Dodaj Artykuł\",\"url\":\"new\",\"icon\":\"fa-plus\",\"color\":\"green\"},{\"name\":\"Komentarze\",\"url\":\"comments\",\"icon\":\"fa-comments\"}]', 30, 1),
        (5,   'link',             'Link',                 '1.0.0', '1', 0, '',             '', 0,    1),
        (6,   'other',            'Inne',                 '1.0.0', '1', 0, '',             '', 0,    1),
        (7,   'blank',            'Pusty',                '1.0.0', '1', 0, '',             '', 0,    1),
        (8,   'login',            '',                     '1.0.0', '1', 1, '',             '', 0,    0),
        (9,   'dashboard',        'Główna Strona',        '1.0.0', '1', 1, 'fa-dashboard', '', 1,    0),
        (10,  'sites',            'Strony',               '1.0.0', '1', 2, 'fa-navicon',   '[{\"name\":\"Menadżer Stron\",\"url\":\"\"},{\"name\":\"Dodaj Stronę\",\"url\":\"new\",\"icon\":\"fa-plus\",\"color\":\"green\"}]', 10, 0),
        (11,  'settings',         'Ustawienia',           '1.0.0', '1', 1, 'fa-cogs',      '', 990,  0),
        (12,  'users',            'Użytkownicy',          '1.0.0', '1', 1, 'fa-users',     '[{\"name\":\"Zarządzaj\",\"url\":\"\"},{\"name\":\"Dodaj nowego\",\"url\":\"new\",\"icon\":\"fa-plus\",\"color\":\"green\"}]', 1000, 0),
        (13,  'blocks',           'Bloki',                '1.0.0', '1', 1, 'fa-th-large',  '[{\"name\":\"Menadżer Bloków\",\"url\":\"\"},{\"name\":\"Dodaj Blok\",\"url\":\"new\",\"icon\":\"fa-plus\",\"color\":\"green\"}]', 20, 0),
        (14,  'bannery',          'Bannery',              '1.0.0', '1', 2, 'fa-image',     '[{\"name\":\"Menadżer Banerów\",\"url\":\"\"},{\"name\":\"Dodaj Baner\",\"url\":\"new\",\"icon\":\"fa-plus\",\"color\":\"green\"}]', 80, 1),
        (15,  'cache',            'Cache',                '1.0.0', '1', 0, '',             '', 0,    0),
        (26,  'modules',          'Moduły',               '1.0.0', '1', 1, 'fa-cubes',     '', 100,  0)
    ");

      // Losowe, neutralne dane startowe (bez danych klientów / brandingu).
    }
    // Canonical module registry for 3.1.0 runtime and panel.
    $pdo->exec("INSERT INTO `tipi_modules`
        (name, display_name, version, status, typ_id, panel_menu, icon, sort, admin_view, site_type)
        VALUES
        ('text',      'Strona z treĹ›ciÄ…', '1.0.0', 'active', 1,  '',  '',             0,    0, 1),
        ('contact',   'Kontakt',           '1.0.0', 'active', 2,  '',  '',             0,    0, 1),
        ('gallery',   'Galeria',           '1.0.0', 'active', 3,  '[{\"name\":\"MenadĹĽer AlbumĂłw\",\"url\":\"\"},{\"name\":\"Dodaj Album\",\"url\":\"new\",\"icon\":\"fa-plus\",\"color\":\"green\"}]', 'fa-image', 40,   2, 1),
        ('posts',     'ArtykuĹ‚y',          '1.0.0', 'active', 4,  '[{\"name\":\"MenadĹĽer ArtykuĹ‚Ăłw\",\"url\":\"\"},{\"name\":\"Dodaj ArtykuĹ‚\",\"url\":\"new\",\"icon\":\"fa-plus\",\"color\":\"green\"},{\"name\":\"Komentarze\",\"url\":\"comments\",\"icon\":\"fa-comments\"}]', 'fa-edit', 30,    2, 1),
        ('link',      'Link',              '1.0.0', 'active', 5,  '',  '',             0,    0, 1),
        ('other',     'Inne',              '1.0.0', 'active', 6,  '',  '',             0,    0, 1),
        ('blank',     'Pusty',             '1.0.0', 'active', 7,  '',  '',             0,    0, 1),
        ('login',     '',                  '1.0.0', 'active', 8,  '',  '',             0,    1, 0),
        ('dashboard', 'GĹ‚Ăłwna Strona',     '1.0.0', 'active', 9,  '',  'fa-dashboard', 1,    1, 0),
        ('sites',     'Strony',            '1.0.0', 'active', 10, '[{\"name\":\"MenadĹĽer Stron\",\"url\":\"\"},{\"name\":\"Dodaj StronÄ™\",\"url\":\"new\",\"icon\":\"fa-plus\",\"color\":\"green\"}]', 'fa-navicon', 10, 2, 0),
        ('settings',  'Ustawienia',        '1.0.0', 'active', 11, '',  'fa-cogs',      990,  1, 0),
        ('users',     'UĹĽytkownicy',       '1.0.0', 'active', 12, '[{\"name\":\"ZarzÄ…dzaj\",\"url\":\"\"},{\"name\":\"Dodaj nowego\",\"url\":\"new\",\"icon\":\"fa-plus\",\"color\":\"green\"}]', 'fa-users', 1000, 1, 0),
        ('blocks',    'Bloki',             '1.0.0', 'active', 13, '[{\"name\":\"MenadĹĽer BlokĂłw\",\"url\":\"\"},{\"name\":\"Dodaj Blok\",\"url\":\"new\",\"icon\":\"fa-plus\",\"color\":\"green\"}]', 'fa-th-large', 20, 1, 0),
        ('bannery',   'Bannery',           '1.0.0', 'active', 14, '[{\"name\":\"MenadĹĽer BanerĂłw\",\"url\":\"\"},{\"name\":\"Dodaj Baner\",\"url\":\"new\",\"icon\":\"fa-plus\",\"color\":\"green\"}]', 'fa-image', 80, 2, 1),
        ('cache',     'Cache',             '1.0.0', 'active', 15, '',  '',             0,    0, 0),
        ('modules',   'ModuĹ‚y',            '1.0.0', 'active', 26, '',  'fa-cubes',     100,  1, 0)
        ON DUPLICATE KEY UPDATE
            display_name = VALUES(display_name),
            version = VALUES(version),
            status = VALUES(status),
            typ_id = VALUES(typ_id),
            panel_menu = VALUES(panel_menu),
            icon = VALUES(icon),
            sort = VALUES(sort),
            admin_view = VALUES(admin_view),
            site_type = VALUES(site_type)");

    $pdo->exec("INSERT INTO `tipi_modules`
        (name, display_name, version, status, typ_id, panel_menu, icon, sort, admin_view, site_type)
        VALUES
        ('text',      'Strona z trescia', '1.0.0', 'active', 1,  '', '', 0, 0, 1),
        ('contact',   'Kontakt', '1.0.0', 'active', 2,  '', '', 0, 0, 1),
        ('gallery',   'Galeria', '1.0.0', 'active', 3,  '[{\"name\":\"Menedzer Albumow\",\"url\":\"\"},{\"name\":\"Dodaj Album\",\"url\":\"new\",\"icon\":\"fa-plus\",\"color\":\"green\"}]', 'fa-image', 40, 2, 1),
        ('posts',     'Artykuly', '1.0.0', 'active', 4,  '[{\"name\":\"Menedzer Artykulow\",\"url\":\"\"},{\"name\":\"Dodaj Artykul\",\"url\":\"new\",\"icon\":\"fa-plus\",\"color\":\"green\"},{\"name\":\"Komentarze\",\"url\":\"comments\",\"icon\":\"fa-comments\"}]', 'fa-edit', 30, 2, 1),
        ('link',      'Link', '1.0.0', 'active', 5,  '', '', 0, 0, 1),
        ('other',     'Inne', '1.0.0', 'active', 6,  '', '', 0, 0, 1),
        ('blank',     'Pusty', '1.0.0', 'active', 7,  '', '', 0, 0, 1),
        ('login',     '', '1.0.0', 'active', 8,  '', '', 0, 1, 0),
        ('dashboard', 'Glowna Strona', '1.0.0', 'active', 9,  '', 'fa-dashboard', 1, 1, 0),
        ('sites',     'Strony', '1.0.0', 'active', 10, '[{\"name\":\"Menedzer Stron\",\"url\":\"\"},{\"name\":\"Dodaj Strone\",\"url\":\"new\",\"icon\":\"fa-plus\",\"color\":\"green\"}]', 'fa-navicon', 10, 2, 0),
        ('settings',  'Ustawienia', '1.0.0', 'active', 11, '', 'fa-cogs', 990, 1, 0),
        ('users',     'Uzytkownicy', '1.0.0', 'active', 12, '[{\"name\":\"Zarzadzaj\",\"url\":\"\"},{\"name\":\"Dodaj nowego\",\"url\":\"new\",\"icon\":\"fa-plus\",\"color\":\"green\"}]', 'fa-users', 1000, 1, 0),
        ('blocks',    'Bloki', '1.0.0', 'active', 13, '[{\"name\":\"Menedzer Blokow\",\"url\":\"\"},{\"name\":\"Dodaj Blok\",\"url\":\"new\",\"icon\":\"fa-plus\",\"color\":\"green\"}]', 'fa-th-large', 20, 1, 0),
        ('bannery',   'Bannery', '1.0.0', 'active', 14, '[{\"name\":\"Menedzer Banerow\",\"url\":\"\"},{\"name\":\"Dodaj Baner\",\"url\":\"new\",\"icon\":\"fa-plus\",\"color\":\"green\"}]', 'fa-image', 80, 2, 1),
        ('cache',     'Cache', '1.0.0', 'active', 15, '', '', 0, 0, 0),
        ('modules',   'Moduly', '1.0.0', 'active', 26, '', 'fa-cubes', 100, 1, 0),
        ('webhooks',  'Webhooks', '2.7.4', 'active', 27, '', 'fa-link', 980, 1, 0),
        ('aiwebmaster', 'AI webmaster', '3.4.0', 'active', NULL, '', 'fa-magic', 0, 1, 0)
        ON DUPLICATE KEY UPDATE
            display_name = VALUES(display_name),
            version = VALUES(version),
            status = VALUES(status),
            typ_id = VALUES(typ_id),
            panel_menu = VALUES(panel_menu),
            icon = VALUES(icon),
            sort = VALUES(sort),
            admin_view = VALUES(admin_view),
            site_type = VALUES(site_type)");

      $seed = strtoupper(bin2hex(random_bytes(2)));
      $brands = ['Aurora', 'Nimbus', 'PixelForge', 'NovaWave', 'BlueBird', 'Asteria'];
      $suffixes = ['Studio', 'Lab', 'Hub', 'Portal', 'Works'];
      $cities = ['Warszawa', 'Krakow', 'Wroclaw', 'Gdansk', 'Poznan', 'Lodz'];
      $palettePrimary = ['rgb(33, 150, 243)', 'rgb(16, 185, 129)', 'rgb(245, 158, 11)', 'rgb(244, 63, 94)'];
      $paletteSecondary = ['rgb(17, 24, 39)', 'rgb(51, 65, 85)', 'rgb(30, 41, 59)', 'rgb(15, 23, 42)'];

      $brand = $brands[random_int(0, count($brands) - 1)];
      $suffix = $suffixes[random_int(0, count($suffixes) - 1)];
      $city = $cities[random_int(0, count($cities) - 1)];
      $siteName = $configuredSiteName !== '' ? $configuredSiteName : ($brand . ' ' . $suffix . ' ' . $seed);
      $baseUrl = $configuredBaseUrl !== '' ? rtrim($configuredBaseUrl, '/') : '';
      $adminSlug = tipi_normalize_admin_slug($configuredAdminSlug);
      $siteEmail = 'kontakt+' . strtolower($seed) . '@example.test';
      $smtpFrom = 'noreply+' . strtolower($seed) . '@example.test';
      $contactAddress = 'ul. Przykladowa ' . random_int(1, 120) . ', ' . $city;
      $contactPhone = '+48 5' . random_int(10, 99) . ' ' . random_int(100, 999) . ' ' . random_int(100, 999);
      $contactNip = (string) random_int(1000000000, 9999999999);
      $contactRegon = (string) random_int(100000000, 999999999);
      $colorPrimary = $palettePrimary[random_int(0, count($palettePrimary) - 1)];
      $colorSecondary = $paletteSecondary[random_int(0, count($paletteSecondary) - 1)];

    $keyform = bin2hex(random_bytes(8));

    $stmtCmsSky = $pdo->prepare("INSERT INTO `cms_settings`
        (`scope`, `key`, value, value_type, label, is_public)
        VALUES ('core', ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            value = VALUES(value),
            value_type = VALUES(value_type),
            label = VALUES(label),
            is_public = VALUES(is_public)");
    foreach ([
        ['layout', 'col1', 'string', 'layout', 0],
        ['design', 'tipi', 'string', 'design', 0],
        ['home_site', 'aktualnosci', 'string', 'home_site', 0],
        ['keyform', $keyform, 'string', 'keyform', 1],
    ] as $setting) {
        $stmtCmsSky->execute($setting);
    }

    // Strony CMS (root) - neutralny zestaw startowy TIPI
    $pdo->exec("INSERT IGNORE INTO `root`
        (id, nazwa, url, path, layout, tresc, tresc_b, tytul_meta, slowa_meta, opis_meta, rodzic, poziom, loock, typ, sort, in_menu, design)
        VALUES
        (1,'Aktualności','aktualnosci','aktualnosci','col1','','','Aktualności','','',0,0,'b',4,1,'1','tipi'),
        (2,'Galeria','galeria','galeria','col1','','','Galeria','','',0,0,'b',3,2,'1','tipi'),
        (3,'Kontakt','kontakt','kontakt','col1','','','Kontakt','','',0,0,'b',2,3,'1','tipi'),
        (4,'Strona główna','home','home','col1','','','Strona główna','','',0,0,'b',1,0,'0','tipi')");

    // Router (moduły natywne)
    $pdo->exec("INSERT IGNORE INTO `router` (typ, value, module) VALUES
        (1,'home','text'),
        (1,'aktualnosci','posts'),
        (1,'galeria','gallery'),
        (1,'kontakt','contact')");

    // Działy postów
    $pdo->exec("INSERT IGNORE INTO `posts_dzialy` (id, nazwa, url, rodzic, sort, status) VALUES
        (1,'Aktualności','aktualnosci-all',0,1,'1'),
      (2,'Poradniki','poradniki',0,2,'1')");

    // Administrator
    $hash = password_hash($adminPass, PASSWORD_BCRYPT);
    $keyx = rand(100000, 999999);
    $stmt = $pdo->prepare("INSERT INTO `users` (name, emailo, pass, access, akt, keyx) VALUES (?, ?, ?, 'ALL', 1, ?)");
    $stmt->execute([$adminName, $adminEmail, $hash, $keyx]);
    $adminId = (int) $pdo->lastInsertId();

    // Przykładowe wpisy startowe (demo)
    $demoPosts = [
      [
        'nazwa' => 'Witamy w nowym demo TIPIcms',
        'url'   => 'witamy-w-nowym-demo-tipicms',
        'opis'  => 'Krótki wpis powitalny po instalacji systemu.',
        'tresc' => '<p>To jest przykładowa treść startowa. Możesz ją edytować lub usunąć w panelu administracyjnym.</p>',
        'gdzial'=> 1,
        'days'  => 0,
      ],
      [
        'nazwa' => 'Jak zacząć pracę z treściami',
        'url'   => 'jak-zaczac-prace-z-tresciami',
        'opis'  => 'Podstawowe kroki publikacji pierwszych podstron i wpisów.',
        'tresc' => '<p>Dodaj własne kategorie, skonfiguruj menu i opublikuj pierwsze wpisy. Wszystkie dane są neutralne i przeznaczone do demo.</p>',
        'gdzial'=> 2,
        'days'  => 1,
      ],
      [
        'nazwa' => 'Przykladowy wpis z losową datą',
        'url'   => 'przykladowy-wpis-z-losowa-data',
        'opis'  => 'Wpis demonstracyjny do testu listy aktualności.',
        'tresc' => '<p>Ten wpis został dodany automatycznie przez instalator jako element startowego zestawu danych demo.</p>',
        'gdzial'=> 1,
        'days'  => random_int(2, 7),
      ],
    ];

    $stmtPost = $pdo->prepare("INSERT INTO `posts`
      (nazwa, url, opis, tresc, foto, gdzial, autor, sort, status, tytul_meta, slowa_meta, opis_meta, czasp, pin)
      VALUES (?, ?, ?, ?, '', ?, ?, ?, '1', '', '', '', ?, 0)");

    $sort = 1;
    foreach ($demoPosts as $post) {
      $publishedAt = (new DateTimeImmutable())
        ->modify('-' . (int)$post['days'] . ' days')
        ->format('Y-m-d H:i:s');

      $stmtPost->execute([
        $post['nazwa'],
        $post['url'],
        $post['opis'],
        $post['tresc'],
        (int) $post['gdzial'],
        $adminId > 0 ? $adminId : 1,
        $sort++,
        $publishedAt,
      ]);
    }

    // Konfiguracja systemu
    $configDefaults = [
      ['site_name', $siteName, 'Nazwa strony', 'text'],
      ['base_url', $baseUrl, 'Adres strony', 'text'],
      ['admin_slug', $adminSlug, 'Slug panelu admina', 'text'],
      ['site_email', $siteEmail, 'Adres e-mail kontaktowy', 'email'],
      ['smtp_host', '', 'SMTP Host', 'text'],
      ['smtp_port', '587', 'SMTP Port', 'text'],
      ['smtp_user', '', 'SMTP Login', 'text'],
      ['smtp_pass', '', 'SMTP Hasło', 'password'],
      ['smtp_from', $smtpFrom, 'SMTP Nadawca', 'email'],
      ['contact_address', $contactAddress, 'Adres siedziby', 'text'],
      ['contact_phone', $contactPhone, 'Telefon', 'text'],
      ['contact_nip', $contactNip, 'NIP', 'text'],
      ['contact_regon', $contactRegon, 'REGON', 'text'],
      ['facebook_url', '', 'Facebook URL', 'text'],
      ['youtube_url', '', 'YouTube URL', 'text'],
      ['instagram_url', '', 'Instagram URL', 'text'],
      ['ga_code', '', 'Google Analytics ID', 'text'],
      ['meta_title', $siteName, 'Meta title', 'text'],
      ['meta_keywords', '', 'Meta keywords', 'textarea'],
      ['meta_desc', 'Strona startowa utworzona w TIPIcms.', 'Meta description', 'textarea'],
      ['copyright', $siteName, 'Copyright', 'text'],
      ['gallery_thumb_ratio', '4:3', 'Proporcja miniatur galerii', 'text'],
      ['gallery_thumb_width', '600', 'Szerokosc miniatur galerii', 'text'],
      ['gallery_full_width', '1920', 'Szerokosc pelnych zdjec galerii', 'text'],
      ['gallery_webp_quality', '90', 'Jakosc WebP galerii', 'text'],
      ['color_primary', $colorPrimary, 'Kolor główny', 'text'],
      ['color_secondary', $colorSecondary, 'Kolor pomocniczy', 'text'],
      ['color_dark', 'rgb(28, 28, 28)', 'Kolor ciemny', 'text'],
    ];

    $stmtCmsConfig = $pdo->prepare("INSERT INTO `cms_settings`
        (`scope`, `key`, value, value_type, label, is_public)
        VALUES ('core', ?, ?, ?, ?, 0)
        ON DUPLICATE KEY UPDATE
            value = VALUES(value),
            value_type = VALUES(value_type),
            label = VALUES(label)");
    foreach ($configDefaults as $cfg) {
        $settingKey = $cfg[0];
        if ($settingKey === 'smtp_user') {
            $settingKey = 'smtp_login';
        } elseif ($settingKey === 'smtp_from') {
            $settingKey = 'smtp_mail';
        } elseif ($settingKey === 'ga_code') {
            $settingKey = 'analitics';
        }

        $valueType = 'string';
        if ($cfg[3] === 'password') {
            $valueType = 'password';
        } elseif ($cfg[3] === 'textarea') {
            $valueType = 'text';
        } elseif ($cfg[3] === 'text' && preg_match('/^[0-9]+$/', (string) $cfg[1])) {
            $valueType = 'int';
        }

        $stmtCmsConfig->execute([$settingKey, $cfg[1], $valueType, $cfg[2]]);
    }

    $pdo->exec("INSERT INTO `cms_read_model_state` (`model`, `dirty`, `updated_at`)
        VALUES
            ('menu', 1, NOW()),
            ('posts', 1, NOW()),
            ('gallery', 1, NOW()),
            ('sitemap', 1, NOW())
        ON DUPLICATE KEY UPDATE
            `dirty` = 1,
            `updated_at` = NOW()");

    registerFreshInstallMigrations($pdo);
}

function registerFreshInstallMigrations(PDO $pdo): void
{
    $migrations = [
        '0001_create_migrations_table' => '2.2.0',
        '0002_users_security_columns' => '2.2.0',
        '0003_charset_core_to_utf8mb4' => '2.2.0',
        '0004_gallery_thumb_ratio_and_settings' => '2.2.1',
        '0005_indexes_hot_paths' => '2.4.3',
        '0006_timestamps_core' => '2.4.3',
        '0007_unify_kv_settings' => '2.4.3',
        '0008_module_registry_alignment' => '2.4.3',
        '0010_root_box_to_blocks' => '2.4.3',
        '0011_cms_audit_log' => '2.5.0',
        '0012_posts_dzial_column' => '2.5.0',
        '0013_read_models' => '2.6.2',
        '0014_content_builder' => '2.7.2',
        '0015_content_builder_drafts' => '2.7.2',
        '0016_webhooks' => '2.7.4',
        '0017_finalize_canonical_data' => '3.1.0',
        '0018_dedupe_tipi_modules' => '3.1.0',
        '0019_seo_meta_fields' => '3.2.0',
        '0020_posts_gallery' => '3.3.0',
        '0021_ai_webmaster' => '3.4.0',
        '0022_ai_connections' => '3.4.0',
    ];

    $stmt = $pdo->prepare("INSERT INTO `cms_migrations` (`migration`, `applied_at`, `tipicms_version`)
        VALUES (?, NOW(), ?)
        ON DUPLICATE KEY UPDATE
            `applied_at` = `applied_at`,
            `tipicms_version` = COALESCE(`tipicms_version`, VALUES(`tipicms_version`))");

    foreach ($migrations as $migration => $version) {
        $stmt->execute([$migration, $version]);
    }
}

// ─── Zapis db.xml ─────────────────────────────────────────────────────────────
function writeDbXml(string $host, string $dbname, string $username, string $password): void
{
    $xmlPath = ROOT_DIR . 'sky/core/xml/db.xml';
    $dir = dirname($xmlPath);
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Nie można utworzyć katalogu sky/core/xml.');
    }

    $esc = fn(string $v): string => htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');

    $xml  = '<?xml version="1.0"?>' . PHP_EOL;
    $xml .= '<config>' . PHP_EOL;
    $xml .= '    <db>' . PHP_EOL;
    $xml .= '        <prefix><![CDATA[]]></prefix>' . PHP_EOL;
    $xml .= '        <host><![CDATA['     . $esc($host)     . ']]></host>'     . PHP_EOL;
    $xml .= '        <username><![CDATA[' . $esc($username) . ']]></username>' . PHP_EOL;
    $xml .= '        <password><![CDATA[' . $esc($password) . ']]></password>' . PHP_EOL;
    $xml .= '        <dbname><![CDATA['   . $esc($dbname)   . ']]></dbname>'   . PHP_EOL;
    $xml .= '    </db>' . PHP_EOL;
    $xml .= '    <admin>' . PHP_EOL;
    $xml .= '        <sufix><![CDATA[]]></sufix>' . PHP_EOL;
    $xml .= '    </admin>' . PHP_EOL;
    $xml .= '</config>' . PHP_EOL;

    if (@file_put_contents($xmlPath, $xml) === false) {
        throw new RuntimeException('Nie można zapisać pliku sky/core/xml/db.xml.');
    }
}

function writeSiteXml(string $siteName, string $baseUrl, string $adminSlug, string $cachePrefix = ''): void
{
    $xmlPath = ROOT_DIR . 'sky/core/xml/site.xml';
    $dir = dirname($xmlPath);
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Nie można utworzyć katalogu sky/core/xml.');
    }

    $cdata = static function (string $value): string {
        return str_replace(']]>', ']]]]><![CDATA[>', $value);
    };

    $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
    $xml .= '<site>' . PHP_EOL;
    $xml .= '    <site_name><![CDATA[' . $cdata($siteName) . ']]></site_name>' . PHP_EOL;
    $xml .= '    <base_url><![CDATA[' . $cdata(rtrim($baseUrl, '/')) . ']]></base_url>' . PHP_EOL;
    $xml .= '    <admin_slug><![CDATA[' . $cdata(tipi_normalize_admin_slug($adminSlug)) . ']]></admin_slug>' . PHP_EOL;
    $xml .= '    <cache_prefix><![CDATA[' . $cdata(\Tipi\Cache\CachePrefix::normalizeOverride($cachePrefix)) . ']]></cache_prefix>' . PHP_EOL;
    $xml .= '</site>' . PHP_EOL;

    if (@file_put_contents($xmlPath, $xml) === false) {
        throw new RuntimeException('Nie można zapisać pliku sky/core/xml/site.xml.');
    }
}

function detectBaseUrl(): string
{
    global $sky;

    $host = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if ($host !== '') {
        $https = (string) ($_SERVER['HTTPS'] ?? '');
        $scheme = $https !== '' && strtolower($https) !== 'off' ? 'https' : 'http';
        return $scheme . '://' . $host;
    }

    return rtrim((string) ($sky['sky']['base_url'] ?? 'http://localhost'), '/');
}

function normalizeBaseUrl(string $url): string
{
    $url = trim($url);
    if ($url !== '' && preg_match('~^https?://~i', $url) !== 1) {
        $url = 'https://' . $url;
    }

    return rtrim($url, '/');
}

function isValidBaseUrl(string $url): bool
{
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }

    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    $host = (string) parse_url($url, PHP_URL_HOST);

    return in_array($scheme, ['http', 'https'], true) && $host !== '';
}

function getInstallEnvironmentChecks(): array
{
    $xmlDir = ROOT_DIR . 'sky/core/xml';

    return [
        [
            'label' => 'PHP 8.4+',
            'ok' => PHP_VERSION_ID >= 80400,
            'required' => true,
            'detail' => 'wykryto PHP ' . PHP_VERSION,
        ],
        installExtensionCheck('pdo_mysql', true),
        installExtensionCheck('mbstring', true),
        installExtensionCheck('json', true),
        installExtensionCheck('simplexml', true),
        installExtensionCheck('openssl', true),
        installWritableCheck($xmlDir, 'Katalog sky/core/xml', true),
        installWritableCheck(ROOT_DIR . 'sky/core/xml/db.xml', 'Plik sky/core/xml/db.xml', true),
        installWritableCheck(ROOT_DIR . 'sky/core/xml/site.xml', 'Plik sky/core/xml/site.xml', true),
        installWritableCheck(ROOT_DIR . '.installed', 'Plik blokady .installed', true),
        installWritableCheck(ROOT_DIR . 'tmp', 'Katalog tmp', false),
        installWritableCheck(ROOT_DIR . 'media', 'Katalog media', false),
        [
            'label' => 'GD albo Imagick',
            'ok' => extension_loaded('gd') || extension_loaded('imagick'),
            'required' => false,
            'detail' => extension_loaded('gd') || extension_loaded('imagick')
                ? 'rozszerzenie grafiki dostepne'
                : 'zalecane do obrobki obrazow',
        ],
    ];
}

function installExtensionCheck(string $extension, bool $required): array
{
    return [
        'label' => 'Rozszerzenie ' . $extension,
        'ok' => extension_loaded($extension),
        'required' => $required,
        'detail' => extension_loaded($extension) ? 'dostepne' : 'brak rozszerzenia',
    ];
}

function installWritableCheck(string $path, string $label, bool $required): array
{
    $exists = file_exists($path);
    $target = $path;
    if (!$exists) {
        $target = dirname($path);
        while (!file_exists($target) && dirname($target) !== $target) {
            $target = dirname($target);
        }
    }
    $ok = $exists ? is_writable($target) : (is_dir($target) && is_writable($target));

    return [
        'label' => $label,
        'ok' => $ok,
        'required' => $required,
        'detail' => $exists
            ? ($ok ? 'mozna zapisac' : 'brak prawa zapisu')
            : ($ok ? 'zostanie utworzony' : 'nie mozna utworzyc'),
    ];
}

// ─── Definicja tabel ──────────────────────────────────────────────────────────
function getSchema(): array
{
    return [

        /* ══════════════════════════════════════════
           RDZEŃ TIPIcms
        ══════════════════════════════════════════ */

        "CREATE TABLE IF NOT EXISTS `root` (
            `id`         int(11)       NOT NULL AUTO_INCREMENT,
            `nazwa`      varchar(255)  NOT NULL,
            `url`        varchar(255)  NOT NULL,
            `path`       varchar(255)  NOT NULL DEFAULT '',
            `layout`     varchar(255)  NOT NULL DEFAULT '',
            `tresc`      text          NOT NULL,
            `tresc_b`    text          NOT NULL,
            `tytul_meta` varchar(255)  NOT NULL,
            `slowa_meta` text          NOT NULL,
            `opis_meta`  text          NOT NULL,
            `seo_noindex` tinyint(1)   NOT NULL DEFAULT 0,
            `og_image`   varchar(512)  NOT NULL DEFAULT '',
            `rodzic`     int(11)       NOT NULL DEFAULT 0,
            `poziom`     int(11)       NOT NULL DEFAULT 0,
            `loock`      set('a','b')  NOT NULL DEFAULT 'b',
            `typ`        int(11)       NOT NULL DEFAULT 1,
            `sort`       int(11)       NOT NULL DEFAULT 0,
            `in_menu`    set('0','1')  NOT NULL DEFAULT '1',
            `design`     varchar(255)  NOT NULL DEFAULT '',
            `created_at`  datetime      NOT NULL DEFAULT current_timestamp(),
            `updated_at`  datetime      NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `url` (`url`),
            KEY `idx_root_rodzic_sort` (`rodzic`, `sort`),
            KEY `idx_root_typ` (`typ`),
            KEY `idx_root_in_menu` (`in_menu`),
            KEY `idx_root_updated_at` (`updated_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `router` (
            `id`     int(11)       NOT NULL AUTO_INCREMENT,
            `typ`    int(11)       NOT NULL DEFAULT 1,
            `value`  varchar(255)  NOT NULL,
            `module` varchar(255)  NOT NULL,
            PRIMARY KEY (`id`),
            KEY `value` (`value`),
            KEY `idx_router_module` (`module`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `users` (
            `id`     int(11)       NOT NULL AUTO_INCREMENT,
            `name`   varchar(255)  NOT NULL,
            `emailo` varchar(255)  NOT NULL,
            `pass`   varchar(255)  NULL DEFAULT NULL,
            `access` text          NOT NULL,
            `akt`    int(11)       NOT NULL DEFAULT 0,
            `keyx`   int(11)       NOT NULL DEFAULT 0,
            `reset_token`   varchar(128) NULL,
            `reset_expires` int(11)      NOT NULL DEFAULT 0,
            `password_changed_at` datetime NULL,
            `last_login_at` datetime NULL,
            `last_login_ip` varchar(45) NULL,
            `failed_attempts` int(11) NOT NULL DEFAULT 0,
            `locked_until` datetime NULL,
            `created_at` datetime NOT NULL DEFAULT current_timestamp(),
            `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_users_emailo` (`emailo`),
            KEY `idx_users_reset_token` (`reset_token`),
            KEY `idx_users_locked_until` (`locked_until`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `menu` (
            `id`     int(11)       NOT NULL AUTO_INCREMENT,
            `nazwa`  varchar(255)  NOT NULL,
            `url`    varchar(255)  NOT NULL,
            `rodzic` int(11)       NOT NULL DEFAULT 0,
            `sort`   int(11)       NOT NULL DEFAULT 0,
            `status` set('0','1')  NOT NULL DEFAULT '1',
            `target` varchar(10)   NOT NULL DEFAULT '',
            `created_at` datetime NOT NULL DEFAULT current_timestamp(),
            `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `idx_menu_rodzic_sort` (`rodzic`, `sort`),
            KEY `idx_menu_status` (`status`),
            KEY `idx_menu_updated_at` (`updated_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `blocks` (
            `id`     int(11)       NOT NULL AUTO_INCREMENT,
            `nazwa`  varchar(255)  NOT NULL,
            `typ`    varchar(50)   NOT NULL DEFAULT 'html',
            `tresc`  longtext      NOT NULL,
            `dest`   int(11)       NOT NULL DEFAULT 1,
            `strona` int(11)       NOT NULL DEFAULT 0,
            `sort`   int(11)       NOT NULL DEFAULT 0,
            `status` set('0','1')  NOT NULL DEFAULT '1',
            `created_at` datetime NOT NULL DEFAULT current_timestamp(),
            `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `idx_blocks_strona_sort` (`strona`, `sort`),
            KEY `idx_blocks_dest_status` (`dest`, `status`),
            KEY `idx_blocks_updated_at` (`updated_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `posts` (
            `id`         int(11)       NOT NULL AUTO_INCREMENT,
            `nazwa`      varchar(512)  NOT NULL,
            `url`        varchar(512)  NOT NULL,
            `opis`       text          NOT NULL,
            `tresc`      longtext      NOT NULL,
            `foto`       varchar(512)  NOT NULL DEFAULT '',
            `galeria`    int unsigned  DEFAULT NULL,
            `gdzial`     int(11)       NOT NULL DEFAULT 0,
            `dzial`      varchar(512)  NOT NULL DEFAULT '',
            `autor`      int(11)       NOT NULL DEFAULT 0,
            `sort`       int(11)       NOT NULL DEFAULT 0,
            `status`     set('0','1')  NOT NULL DEFAULT '1',
            `tytul_meta` varchar(512)  NOT NULL DEFAULT '',
            `slowa_meta` text          NOT NULL,
            `opis_meta`  text          NOT NULL,
            `seo_noindex` tinyint(1)   NOT NULL DEFAULT 0,
            `og_image`   varchar(512)  NOT NULL DEFAULT '',
            `czasp`      datetime      DEFAULT NULL,
            `pin`        tinyint       DEFAULT 0,
            `created_at` datetime      NOT NULL DEFAULT current_timestamp(),
            `updated_at` datetime      NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `url`    (`url`(255)),
            KEY `gdzial` (`gdzial`),
            KEY `status` (`status`),
            KEY `idx_posts_czasp` (`czasp`),
            KEY `idx_posts_pin_czasp` (`pin`, `czasp`),
            KEY `idx_posts_updated_at` (`updated_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `posts_dzialy` (
            `id`     int(11)       NOT NULL AUTO_INCREMENT,
            `nazwa`  varchar(255)  NOT NULL,
            `url`    varchar(255)  NOT NULL,
            `rodzic` int(11)       NOT NULL DEFAULT 0,
            `sort`   int(11)       NOT NULL DEFAULT 0,
            `status` set('0','1')  NOT NULL DEFAULT '1',
            `created_at` datetime NOT NULL DEFAULT current_timestamp(),
            `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `idx_posts_dzialy_rodzic_sort` (`rodzic`, `sort`),
            KEY `idx_posts_dzialy_status` (`status`),
            KEY `idx_posts_dzialy_updated_at` (`updated_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `posts_comments` (
            `id`      int(11)       NOT NULL AUTO_INCREMENT,
            `id_post` int(11)       NOT NULL,
            `autor`   varchar(255)  NOT NULL,
            `email`   varchar(255)  NOT NULL,
            `tresc`   text          NOT NULL,
            `czasp`   datetime      DEFAULT NULL,
            `status`  set('0','1')  NOT NULL DEFAULT '0',
            `created_at` datetime NOT NULL DEFAULT current_timestamp(),
            `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `id_post` (`id_post`),
            KEY `idx_posts_comments_updated_at` (`updated_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `gallery` (
            `id`      int(11)       NOT NULL AUTO_INCREMENT,
            `nazwa`   varchar(255)  NOT NULL,
            `opis`    text          NOT NULL,
            `folder`  varchar(255)  NOT NULL,
            `cover`   varchar(255)  NOT NULL DEFAULT '',
            `sort`    int(11)       NOT NULL DEFAULT 0,
            `in_menu` set('0','1')  NOT NULL DEFAULT '1',
            `status`  set('0','1')  NOT NULL DEFAULT '1',
            `czasp`   datetime      DEFAULT NULL,
            `thumb_ratio` varchar(16) NULL DEFAULT NULL,
            `created_at` datetime NOT NULL DEFAULT current_timestamp(),
            `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `idx_gallery_status_sort` (`status`, `sort`),
            KEY `idx_gallery_in_menu` (`in_menu`),
            KEY `idx_gallery_updated_at` (`updated_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `bannery` (
            `id`          int(11)       NOT NULL AUTO_INCREMENT,
            `nazwa`       varchar(255)  NOT NULL,
            `foto`        varchar(255)  NOT NULL DEFAULT '',
            `foto_mobile` varchar(255)  NOT NULL DEFAULT '',
            `link`        varchar(255)  NOT NULL DEFAULT '',
            `sort`        int(11)       NOT NULL DEFAULT 0,
            `status`      set('0','1')  NOT NULL DEFAULT '1',
            `created_at` datetime NOT NULL DEFAULT current_timestamp(),
            `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `idx_bannery_status_sort` (`status`, `sort`),
            KEY `idx_bannery_updated_at` (`updated_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `cron` (
            `id`       int(11)       NOT NULL AUTO_INCREMENT,
            `nazwa`    varchar(255)  NOT NULL,
            `modul`    varchar(255)  NOT NULL,
            `interwal` int(11)       NOT NULL DEFAULT 3600,
            `ostatni`  datetime      DEFAULT NULL,
            `status`   set('0','1')  NOT NULL DEFAULT '1',
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `redirect` (
            `id`    int(11)      NOT NULL AUTO_INCREMENT,
            `subid` int(11)      NOT NULL DEFAULT 0,
            `url`   varchar(255) NOT NULL DEFAULT '',
            PRIMARY KEY (`id`),
            KEY `idx_redirect_url` (`url`),
            KEY `idx_redirect_subid` (`subid`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `tipi_modules` (
            `id`           int(11) NOT NULL AUTO_INCREMENT,
            `name`         varchar(100) NOT NULL,
            `display_name` varchar(255) NOT NULL,
            `version`      varchar(20)  NOT NULL,
            `status`       enum('active','inactive','installed','uninstalled') DEFAULT 'active',
            `install_date` timestamp NOT NULL DEFAULT current_timestamp(),
            `update_date`  timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            `config`       text DEFAULT NULL,
            `dependencies` text DEFAULT NULL,
            `typ_id`       int(11) DEFAULT NULL,
            `manifest_path` varchar(255) DEFAULT NULL,
            `panel_menu`   text DEFAULT NULL,
            `icon`         varchar(64) DEFAULT NULL,
            `sort`         int(11) NOT NULL DEFAULT 0,
            `admin_view`   tinyint(1) NOT NULL DEFAULT 0,
            `site_type`    tinyint(1) NOT NULL DEFAULT 0,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_module_name` (`name`),
            KEY `idx_tipi_modules_typ_id` (`typ_id`),
            KEY `idx_tipi_modules_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

          /* ══════════════════════════════════════════
              USTAWIENIA SYSTEMOWE
          ══════════════════════════════════════════ */

        "CREATE TABLE IF NOT EXISTS `cms_settings` (
            `scope`      varchar(32)  NOT NULL DEFAULT 'core',
            `key`        varchar(128) NOT NULL,
            `value`      longtext DEFAULT NULL,
            `value_type` enum('string','int','bool','json','text','password') NOT NULL DEFAULT 'string',
            `label`      varchar(255) DEFAULT NULL,
            `is_public`  tinyint(1) NOT NULL DEFAULT 0,
            `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`scope`, `key`),
            KEY `idx_cms_settings_updated_at` (`updated_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `cms_migrations` (
            `migration` varchar(191) NOT NULL,
            `applied_at` datetime NOT NULL DEFAULT current_timestamp(),
            `tipicms_version` varchar(20) NULL,
            PRIMARY KEY (`migration`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `cms_audit_log` (
            `id` bigint unsigned NOT NULL AUTO_INCREMENT,
            `user_id` int unsigned NULL DEFAULT NULL,
            `action` varchar(100) NOT NULL,
            `entity` varchar(100) NULL DEFAULT NULL,
            `entity_id` varchar(64) NULL DEFAULT NULL,
            `ip` varchar(45) NULL DEFAULT NULL,
            `user_agent` varchar(255) NULL DEFAULT NULL,
            `details` text NULL,
            `created_at` datetime NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `idx_audit_user` (`user_id`),
            KEY `idx_audit_action` (`action`),
            KEY `idx_audit_created` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `cms_read_model_state` (
            `model` varchar(64) NOT NULL,
            `dirty` tinyint(1) NOT NULL DEFAULT 1,
            `source_checksum` char(40) NULL DEFAULT NULL,
            `rebuilt_at` datetime NULL DEFAULT NULL,
            `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`model`),
            KEY `idx_read_model_dirty` (`dirty`),
            KEY `idx_read_model_rebuilt` (`rebuilt_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `cms_read_menu` (
            `id` int unsigned NOT NULL,
            `parent_id` int unsigned NOT NULL DEFAULT 0,
            `url` varchar(255) NOT NULL DEFAULT '',
            `typ` int unsigned NOT NULL DEFAULT 0,
            `title` varchar(255) NOT NULL DEFAULT '',
            `surl` varchar(512) NOT NULL DEFAULT '',
            `in_menu` varchar(8) NOT NULL DEFAULT '',
            `sort_order` int NOT NULL DEFAULT 0,
            `payload` mediumtext NULL,
            `updated_at` datetime NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `idx_read_menu_parent_sort` (`parent_id`, `sort_order`, `id`),
            KEY `idx_read_menu_in_menu` (`in_menu`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `cms_read_posts_listing` (
            `post_id` int unsigned NOT NULL,
            `url` varchar(255) NOT NULL DEFAULT '',
            `title` varchar(255) NOT NULL DEFAULT '',
            `foto` varchar(255) NOT NULL DEFAULT '',
            `gdzial` int unsigned NOT NULL DEFAULT 0,
            `dzial_ids` varchar(1024) NOT NULL DEFAULT '',
            `published_at` datetime NULL DEFAULT NULL,
            `payload` mediumtext NULL,
            `updated_at` datetime NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`post_id`),
            KEY `idx_read_posts_published` (`published_at`, `post_id`),
            KEY `idx_read_posts_gdzial` (`gdzial`, `published_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `cms_read_gallery_listing` (
            `gallery_id` int unsigned NOT NULL,
            `title` varchar(255) NOT NULL DEFAULT '',
            `status` varchar(8) NOT NULL DEFAULT '',
            `in_menu` varchar(8) NOT NULL DEFAULT '',
            `sort_order` int NOT NULL DEFAULT 0,
            `payload` mediumtext NULL,
            `updated_at` datetime NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`gallery_id`),
            KEY `idx_read_gallery_menu` (`status`, `in_menu`, `sort_order`, `gallery_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `cms_read_sitemap` (
            `id` bigint unsigned NOT NULL AUTO_INCREMENT,
            `source` varchar(32) NOT NULL,
            `source_id` int unsigned NOT NULL DEFAULT 0,
            `loc_path` varchar(512) NOT NULL DEFAULT '',
            `priority` decimal(3,2) NOT NULL DEFAULT 0.80,
            `image_path` varchar(512) NULL DEFAULT NULL,
            `sort_order` int NOT NULL DEFAULT 0,
            `updated_at` datetime NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_read_sitemap_source` (`source`, `source_id`),
            KEY `idx_read_sitemap_source_sort` (`source`, `sort_order`, `id`),
            KEY `idx_read_sitemap_loc` (`loc_path`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `cms_content_layouts` (
            `id` bigint unsigned NOT NULL AUTO_INCREMENT,
            `entity_type` varchar(32) NOT NULL,
            `entity_id` int unsigned NOT NULL,
            `content_mode` varchar(16) NOT NULL DEFAULT 'wysiwyg',
            `renderer_profile` varchar(32) NOT NULL DEFAULT 'bootstrap_3',
            `schema_version` smallint unsigned NOT NULL DEFAULT 1,
            `schema_json` mediumtext NULL,
            `version` int unsigned NOT NULL DEFAULT 1,
            `created_by` int unsigned NULL DEFAULT NULL,
            `created_at` datetime NOT NULL DEFAULT current_timestamp(),
            `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_content_layout_entity` (`entity_type`, `entity_id`),
            KEY `idx_content_layout_mode` (`content_mode`),
            KEY `idx_content_layout_updated` (`updated_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `cms_content_revisions` (
            `id` bigint unsigned NOT NULL AUTO_INCREMENT,
            `layout_id` bigint unsigned NOT NULL,
            `version` int unsigned NOT NULL,
            `content_mode` varchar(16) NOT NULL,
            `renderer_profile` varchar(32) NOT NULL,
            `schema_version` smallint unsigned NOT NULL DEFAULT 1,
            `schema_json` mediumtext NULL,
            `legacy_html` mediumtext NULL,
            `created_by` int unsigned NULL DEFAULT NULL,
            `created_at` datetime NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_content_revision_version` (`layout_id`, `version`),
            KEY `idx_content_revision_created` (`layout_id`, `created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `cms_content_drafts` (
            `id` bigint unsigned NOT NULL AUTO_INCREMENT,
            `entity_type` varchar(32) NOT NULL,
            `entity_id` int unsigned NOT NULL,
            `user_id` int unsigned NOT NULL,
            `base_version` int unsigned NOT NULL DEFAULT 0,
            `content_mode` varchar(16) NOT NULL DEFAULT 'wysiwyg',
            `renderer_profile` varchar(32) NOT NULL DEFAULT 'bootstrap_3',
            `schema_version` smallint unsigned NOT NULL DEFAULT 1,
            `schema_json` mediumtext NULL,
            `created_at` datetime NOT NULL DEFAULT current_timestamp(),
            `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_content_draft_editor` (`entity_type`, `entity_id`, `user_id`),
            KEY `idx_content_draft_updated` (`updated_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `cms_ai_connections` (
            `provider` varchar(16) NOT NULL,
            `api_key_encrypted` text NOT NULL,
            `model` varchar(128) NOT NULL DEFAULT '',
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`provider`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `cms_webhooks` (
            `id` bigint unsigned NOT NULL AUTO_INCREMENT,
            `name` varchar(120) NOT NULL,
            `event` varchar(120) NOT NULL DEFAULT '*',
            `url` varchar(500) NOT NULL,
            `secret` varchar(191) NULL DEFAULT NULL,
            `headers_json` text NULL,
            `status` tinyint(1) NOT NULL DEFAULT 1,
            `timeout_seconds` smallint unsigned NOT NULL DEFAULT 10,
            `max_attempts` tinyint unsigned NOT NULL DEFAULT 5,
            `created_at` datetime NOT NULL DEFAULT current_timestamp(),
            `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `idx_webhooks_event_status` (`event`, `status`),
            KEY `idx_webhooks_updated` (`updated_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `cms_webhook_deliveries` (
            `id` bigint unsigned NOT NULL AUTO_INCREMENT,
            `webhook_id` bigint unsigned NULL DEFAULT NULL,
            `event` varchar(120) NOT NULL,
            `payload_json` mediumtext NOT NULL,
            `status` varchar(20) NOT NULL DEFAULT 'queued',
            `attempts` tinyint unsigned NOT NULL DEFAULT 0,
            `next_attempt_at` datetime NOT NULL DEFAULT current_timestamp(),
            `last_http_code` smallint unsigned NULL DEFAULT NULL,
            `last_error` text NULL,
            `response_body` mediumtext NULL,
            `created_at` datetime NOT NULL DEFAULT current_timestamp(),
            `sent_at` datetime NULL DEFAULT NULL,
            `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `idx_webhook_deliveries_queue` (`status`, `next_attempt_at`),
            KEY `idx_webhook_deliveries_event` (`event`, `created_at`),
            KEY `idx_webhook_deliveries_webhook` (`webhook_id`, `created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    ];
}

?><!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
  <meta name="robots" content="noindex, nofollow">
  <title>Instalacja – TIPIcms</title>

  <!-- Bootstrap (AdminLTE) -->
  <link rel="stylesheet" href="<?php echo htmlspecialchars(tipi_admin_path('panel/bootstrap/css/bootstrap.min.css')); ?>">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
  <!-- AdminLTE -->
  <link rel="stylesheet" href="<?php echo htmlspecialchars(tipi_admin_path('panel/dist/css/AdminLTE.min.css')); ?>">
  <!-- Skin -->
  <link rel="stylesheet" href="<?php echo htmlspecialchars(tipi_admin_path('panel/dist/css/skins/_all-skins.min.css')); ?>">
  <style>
    /* layout helpers */
    .login-logo img { max-height: 80px; width: auto; }
    .install-section-title {
      font-size: 10px; font-weight: 700; text-transform: uppercase;
      letter-spacing: 1.2px; color: #aaa;
      margin: 18px 0 10px; padding-bottom: 6px;
      border-bottom: 1px solid #f0f0f0;
    }
    .alert-install {
      background: #fef2f2; border: 1px solid #fca5a5;
      border-radius: 4px; padding: 12px 15px; margin-bottom: 15px;
    }
    .alert-install p { margin: 0 0 4px; font-size: 13px; color: #c0392b; }
    .alert-install p:last-child { margin: 0; }
    .install-success { text-align: center; padding: 20px 0; }
    .install-success .fa-check-circle { font-size: 56px; color: #27ae60; display: block; margin-bottom: 14px; }
    .install-success h3 { color: #27ae60; margin-bottom: 10px; }
    .install-success p { color: #555; font-size: 14px; line-height: 1.6; margin-bottom: 0; }
    .environment-list { margin: 8px 0 18px; }
    .environment-check {
      display: table; width: 100%; padding: 7px 0;
      border-bottom: 1px solid #f2f2f2; font-size: 12px;
    }
    .environment-check:last-child { border-bottom: 0; }
    .environment-check .check-icon { display: table-cell; width: 22px; vertical-align: top; }
    .environment-check .check-body { display: table-cell; vertical-align: top; }
    .environment-check .check-detail { color: #777; display: block; }
    .environment-check.ok .check-icon { color: #27ae60; }
    .environment-check.fail .check-icon { color: #c0392b; }
    .environment-check.warn .check-icon { color: #f39c12; }
  </style>
</head>
<body class="skin-blue login-page">

<div class="login-box">

  <!-- Logo -->
  <div class="login-logo">
    <img src="design/tipi/images/logo.png"
         onerror="this.style.display='none';this.nextElementSibling.style.display='block'"
         alt="TIPIcms">
    <span style="display:none;font-size:24px;font-weight:700;color:#fff;letter-spacing:1px;">TIPIcms</span>
    <div class="login-logo-sub">TIPIcms&ndash; Instalator systemu</div>
  </div>

  <div class="login-box-body">

    <?php if ($step === 'success'): ?>

    <div class="install-success">
      <i class="fa fa-check-circle"></i>
      <h3>Instalacja zakończona!</h3>
      <p>
        Baza danych i konfiguracja zostały zapisane.<br>
        Plik <code>sky/core/xml/db.xml</code> jest gotowy.<br>
        Plik <code>sky/core/xml/site.xml</code> jest gotowy.<br>
        Możesz teraz zalogować się do panelu administratora.
      </p>
      <a href="<?php echo htmlspecialchars(tipi_admin_url()); ?>" class="btn btn-block btn-success" style="margin-top:20px;">
        <i class="fa fa-sign-in"></i>&nbsp; Przejdź do panelu admina
      </a>
    </div>

    <?php else: ?>

    <p class="login-box-msg" style="padding-bottom:4px;">
      Wypełnij pola, aby zainstalować system.
    </p>

    <?php if (!empty($errors)): ?>
    <div class="alert-install">
      <?php foreach ($errors as $err): ?>
      <p><i class="fa fa-exclamation-triangle"></i>&nbsp; <?= $err ?></p>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="install-section-title"><i class="fa fa-check-square-o"></i>&nbsp; Srodowisko</div>
    <div class="environment-list">
      <?php foreach ($environmentChecks as $check): ?>
      <?php
        $statusClass = !empty($check['ok']) ? 'ok' : (!empty($check['required']) ? 'fail' : 'warn');
        $statusIcon = !empty($check['ok']) ? 'fa-check-circle' : (!empty($check['required']) ? 'fa-times-circle' : 'fa-exclamation-circle');
      ?>
      <div class="environment-check <?= $statusClass ?>">
        <span class="check-icon"><i class="fa <?= $statusIcon ?>"></i></span>
        <span class="check-body">
          <strong><?= htmlspecialchars($check['label']) ?></strong>
          <?php if (!empty($check['required'])): ?><small> wymagane</small><?php endif; ?>
          <span class="check-detail"><?= htmlspecialchars($check['detail']) ?></span>
        </span>
      </div>
      <?php endforeach; ?>
    </div>

    <form method="POST" action="" autocomplete="off">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">

      <div class="install-section-title"><i class="fa fa-globe"></i>&nbsp; Strona</div>

      <div class="form-group has-feedback">
        <input type="text" name="site_name" class="form-control" placeholder="Nazwa strony"
               value="<?= htmlspecialchars($_POST['site_name'] ?? $siteDefaults['site_name']) ?>" required>
        <span class="fa fa-font form-control-feedback"></span>
      </div>
      <div class="form-group has-feedback">
        <input type="url" name="base_url" class="form-control" placeholder="Adres strony, np. https://pzball.pl"
               value="<?= htmlspecialchars($_POST['base_url'] ?? $siteDefaults['base_url']) ?>" required>
        <span class="fa fa-link form-control-feedback"></span>
      </div>
      <div class="form-group has-feedback">
        <input type="text" name="admin_slug" class="form-control" placeholder="Slug panelu, np. panel"
               value="<?= htmlspecialchars($_POST['admin_slug'] ?? $siteDefaults['admin_slug']) ?>" required pattern="[A-Za-z0-9_-]+">
        <span class="fa fa-shield form-control-feedback"></span>
      </div>
      <div class="form-group has-feedback">
        <input type="text" name="cache_prefix" class="form-control" placeholder="Prefiks cache APCu (opcjonalny; domyślnie z adresu strony)"
               value="<?= htmlspecialchars($_POST['cache_prefix'] ?? $siteDefaults['cache_prefix']) ?>" pattern="[A-Za-z0-9][A-Za-z0-9_.:-]{0,119}">
        <span class="fa fa-database form-control-feedback"></span>
      </div>

      <div class="install-section-title"><i class="fa fa-database"></i>&nbsp; Baza danych</div>

      <div class="form-group has-feedback">
        <input type="text" name="db_host" class="form-control" placeholder="Host (np. localhost)"
               value="<?= htmlspecialchars($_POST['db_host'] ?? $xmlDefaults['host']) ?>" required>
        <span class="fa fa-server form-control-feedback"></span>
      </div>
      <div class="form-group has-feedback">
        <input type="text" name="db_name" class="form-control" placeholder="Nazwa bazy danych"
               value="<?= htmlspecialchars($_POST['db_name'] ?? $xmlDefaults['dbname']) ?>" required>
        <span class="fa fa-table form-control-feedback"></span>
      </div>
      <div class="form-group has-feedback">
        <input type="text" name="db_user" class="form-control" placeholder="Użytkownik MySQL"
               value="<?= htmlspecialchars($_POST['db_user'] ?? $xmlDefaults['username']) ?>" required>
        <span class="fa fa-user form-control-feedback"></span>
      </div>
      <div class="form-group has-feedback">
        <input type="password" name="db_pass" class="form-control" placeholder="Hasło MySQL"
               value="" autocomplete="new-password">
        <span class="fa fa-lock form-control-feedback"></span>
      </div>

      <div class="install-section-title"><i class="fa fa-user-circle"></i>&nbsp; Administrator</div>

      <div class="form-group has-feedback">
        <input type="text" name="admin_name" class="form-control" placeholder="Login administratora"
               value="<?= htmlspecialchars($_POST['admin_name'] ?? 'admin') ?>" required>
        <span class="fa fa-user form-control-feedback"></span>
      </div>
      <div class="form-group has-feedback">
        <input type="email" name="admin_email" class="form-control" placeholder="E-mail administratora"
               value="<?= htmlspecialchars($_POST['admin_email'] ?? '') ?>" required>
        <span class="fa fa-envelope form-control-feedback"></span>
      </div>
      <div class="form-group has-feedback">
        <input type="password" name="admin_pass" class="form-control" placeholder="Hasło (min. 8 znaków)"
               value="" autocomplete="new-password" required>
        <span class="fa fa-lock form-control-feedback"></span>
      </div>
      <div class="form-group has-feedback">
        <input type="password" name="admin_pass2" class="form-control" placeholder="Powtórz hasło"
               value="" autocomplete="new-password" required>
        <span class="fa fa-lock form-control-feedback"></span>
      </div>

      <div class="row" style="margin-top:6px;">
        <div class="col-xs-12">
          <button type="submit" class="btn btn-primary btn-block btn-flat">
            <i class="fa fa-cog"></i>&nbsp; Zainstaluj system
          </button>
        </div>
      </div>
    </form>

    <?php endif; ?>

  </div><!-- /.login-box-body -->
</div><!-- /.login-box -->

<!-- jQuery -->
<script src="tipiadmin/panel/plugins/jQuery/jQuery-2.1.4.min.js"></script>
<!-- Bootstrap -->
<script src="tipiadmin/panel/bootstrap/js/bootstrap.min.js"></script>
</body>
</html>
