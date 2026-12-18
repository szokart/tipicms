<?php
require_once __DIR__ . '/sky/core/error_handler.php';
tipi_bootstrap_error_mode();
require_once __DIR__ . '/sky/core/admin_url.php';

$sky = [];
require __DIR__ . '/sky/sky.php';

function tipi_is_installed(string $rootDir): bool
{
  if (file_exists($rootDir . '/.installed')) {
    return true;
  }

  $dbConfigPath = $rootDir . '/sky/core/xml/db.xml';
  if (!file_exists($dbConfigPath)) {
    return false;
  }

  $dbConfig = @simplexml_load_file($dbConfigPath);
  if ($dbConfig === false || !isset($dbConfig->db)) {
    return false;
  }

  return trim((string) $dbConfig->db->host) !== ''
    && trim((string) $dbConfig->db->dbname) !== ''
    && trim((string) $dbConfig->db->username) !== '';
}

/* ── Ekran powitalny – brak instalacji ───────────────────────────────────────
   Jeśli nie istnieje plik .installed (tworzony przez install.php po udanej
   instalacji), pokazujemy stronę informacyjną w stylu tipiadmin i kończymy.
   Dostęp do /install.php pozostaje wolny (obsługiwany przez Apache/Nginx).
──────────────────────────────────────────────────────────────────────────── */
if (!tipi_is_installed(__DIR__)) {
    $assetBase = rtrim((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
        . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'), '/');
?><!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
  <meta name="robots" content="noindex, nofollow">
  <title>TIPIcms system zarządzania treścią</title>
  <!-- Bootstrap (AdminLTE) -->
  <link rel="stylesheet" href="<?php echo htmlspecialchars(tipi_admin_path('panel/bootstrap/css/bootstrap.min.css')); ?>">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.4.0/css/font-awesome.min.css">
  <!-- AdminLTE -->
  <link rel="stylesheet" href="<?php echo htmlspecialchars(tipi_admin_path('panel/dist/css/AdminLTE.min.css')); ?>">
  <link rel="stylesheet" href="<?php echo htmlspecialchars(tipi_admin_path('panel/dist/css/skins/_all-skins.min.css')); ?>">
  <style>
    .login-logo img { max-height: 80px; width: auto; }
    .install-info-box { text-align: center; padding: 10px 0 24px; }
    .install-info-box .fa-wrench { font-size: 52px; color: #3c8dbc; display: block; margin-bottom: 16px; }
    .install-info-box h3 { color: #3c8dbc; font-weight: 700; margin-bottom: 10px; font-size: 20px; }
    .install-info-box p { font-size: 13px; color: #666; line-height: 1.7; margin-bottom: 0; }
    .install-info-box code { background: #f4f4f4; padding: 1px 5px; border-radius: 3px; font-size: 12px; }
    .btn-install { margin-top: 22px; }
    .steps-box {
      text-align: left; background: #f8f9fa; border-radius: 4px;
      padding: 14px 18px; margin-top: 18px; font-size: 13px; color: #555;
    }
    .steps-box ol { margin: 0; padding-left: 18px; }
    .steps-box li { padding: 3px 0; line-height: 1.6; }
    .powered { margin-top: 18px; font-size: 11px; color: #aaa; }
    .powered a { color: #888; }
    .powered a:hover { color: #3c8dbc; }
  </style>
</head>
<body class="skin-blue login-page">

<div class="login-box">

  <div class="login-logo">
    <img src="design/tipi/images/logo.png"
         onerror="this.style.display='none';this.nextElementSibling.style.display='block'"
         alt="TIPIcms">
    <span style="display:none;font-size:26px;font-weight:800;color:#fff;letter-spacing:1px;">TIPIcms</span>
  </div>

  <div class="login-box-body">
    <p class="login-box-msg" style="padding-bottom:8px;">
      <i class="fa fa-info-circle" style="color:#3c8dbc;"></i>
      &nbsp;System <strong>TIPIcms</strong> wymaga instalacji
    </p>

    <div class="install-info-box">
      <i class="fa fa-wrench"></i>
      <h3>Strona nie jest jeszcze skonfigurowana</h3>
      <p>
        Baza danych nie została skonfigurowana.<br>
        Uruchom instalator, aby przygotować system.
      </p>

      <div class="steps-box">
        <ol>
          <li>Kliknij przycisk <strong>„Uruchom instalator"</strong> poniżej</li>
          <li>Podaj dane połączenia z bazą MySQL</li>
          <li>Ustaw konto administratora</li>
          <li>Po instalacji zaloguj się do <code><?php echo htmlspecialchars(ltrim(tipi_admin_path(), '/')); ?>/</code></li>
        </ol>
      </div>

      <a href="install.php" class="btn btn-primary btn-block btn-flat btn-install">
        <i class="fa fa-cog"></i>&nbsp; Uruchom instalator
      </a>

      <div class="powered">
        Powered by <a href="https://tipicms.pl" target="_blank" rel="noopener">TIPIcms</a><br>
        Created by <a href="https://septsite.pl" target="_blank" rel="noopener">Septsite.pl</a>
        &nbsp;&bull;&nbsp; SzokArt Anna Mieńko &copy; <?= date('Y') ?>
      </div>
    </div>
  </div><!-- /.login-box-body -->
</div><!-- /.login-box -->

<script src="<?php echo htmlspecialchars(tipi_admin_path('panel/plugins/jQuery/jQuery-2.1.4.min.js')); ?>"></script>
<script src="<?php echo htmlspecialchars(tipi_admin_path('panel/bootstrap/js/bootstrap.min.js')); ?>"></script>
</body>
</html><?php
    exit();
}
/* ── koniec ekranu powitalnego ─────────────────────────────────────────── */

function permanentRedirect(string $target): void
{
    header('HTTP/1.1 301 Moved Permanently');
    header('Location: '.$target);
    exit();
}

function serveRootTextFile(string $rootDir, string $requestPath, string $contentType): void
{
  $relativePath = ltrim($requestPath, '/');
  $filePath = $rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);

  if (!is_file($filePath)) {
    header('HTTP/1.1 404 Not Found');
    header('Content-Type: text/plain; charset=UTF-8');
    echo '404 Not Found';
    exit();
  }

  header('Content-Type: ' . $contentType . '; charset=UTF-8');
  header('Content-Length: ' . (string) filesize($filePath));
  readfile($filePath);
  exit();
}

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
$normalizedPath = rtrim($requestPath, '/');
$normalizedPath = $normalizedPath === '' ? '/' : $normalizedPath;

if ($normalizedPath === '/sitemap.xml') {
  serveRootTextFile(__DIR__, 'sitemap.xml', 'application/xml');
}

if ($normalizedPath === '/robots.txt') {
  serveRootTextFile(__DIR__, 'robots.txt', 'text/plain');
}

if ($normalizedPath === '/llms.txt') {
  serveRootTextFile(__DIR__, 'llms.txt', 'text/plain');
}

if ($normalizedPath === '/llms-full.txt') {
  serveRootTextFile(__DIR__, 'llms-full.txt', 'text/plain');
}

if (str_starts_with($normalizedPath, '/api')) {
  define('ROOT_DIR', dirname(__FILE__).'/');
  include_once __DIR__ . "/sky/air.php";
  include_once __DIR__ . "/sky/sky.php";
  if (class_exists('TipiApi', false) && TipiApi::handle($normalizedPath)) {
    exit();
  }
}

$host = $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? '');
$hostNoPort = strtolower((string) preg_replace('/:\d+$/', '', (string) $host));
$redirectBase = 'https://'.$host;
$legacyProductHosts = ['tipicms.szokart.pl', 'www.tipicms.szokart.pl'];

if (in_array($hostNoPort, $legacyProductHosts, true)) {
    $adminSlug = function_exists('tipi_admin_slug') ? trim((string) tipi_admin_slug(), '/') : 'tipiadmin';
    $isAdminPath = $adminSlug !== '' && (
        $normalizedPath === '/' . $adminSlug
        || str_starts_with($normalizedPath, '/' . $adminSlug . '/')
    );
    if (!$isAdminPath) {
        $query = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_QUERY);
        $target = 'https://tipicms.pl' . ($normalizedPath === '/' ? '/' : $normalizedPath);
        if (is_string($query) && $query !== '') {
            $target .= '?' . $query;
        }
        permanentRedirect($target);
    }
}

// Generic core aliases only. Client-specific redirects belong in local layers.
$redirects = [
    '/index' => '/',
];

if (isset($redirects[$normalizedPath])) {
    $path = $redirects[$normalizedPath];
    $target = $path === '/' ? $redirectBase : $redirectBase.$path;
    permanentRedirect($target);
}

// if ($_SERVER['REQUEST_URI'] == '/druzyna/nabor') {
//     header("HTTP/1.1 302 Found");
//     header("Location: https://".$_SERVER['HTTP_HOST'].'/akutalnosci/nabor-do-druzyny-baseballowej');
//     exit();
// }

//include_once("sky/minihtml.php");
//ob_start("sanitize_output");
//define('ROOT_DIR', '');
if (!defined('ROOT_DIR')) {
  define('ROOT_DIR', dirname(__FILE__).'/');
}

require_once __DIR__ . '/src/Tipi/Security/SessionCookie.php';
require_once __DIR__ . '/src/Tipi/Security/CsrfNonce.php';
\Tipi\Security\SessionCookie::startSession();
\Tipi\Security\CsrfNonce::get();

if (class_exists('FullPageCache')) {
    FullPageCache::bootstrap();
}

include_once __DIR__ . "/sky/ini.php";
