<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Dostep tylko z CLI.\n";
    exit(1);
}

if (!defined('TIPI_ROOT_DIR')) {
    define('TIPI_ROOT_DIR', dirname(__DIR__, 2));
}

function wcag32Out(string $message): void
{
    fwrite(STDOUT, $message . PHP_EOL);
}

function wcag32Err(string $message): void
{
    fwrite(STDERR, $message . PHP_EOL);
}

function wcag32Usage(): void
{
    wcag32Out('TIPIcms 3.2.0 — weryfikacja dostepnosci (Accessible Foundation)');
    wcag32Out('Uzycie: php sky/cli/wcag32.php [opcje]');
    wcag32Out('  --check          uruchom statyczna bramke WCAG (domyslnie)');
    wcag32Out('  --http           dodaj kontrole HTTP wyrenderowanych widokow');
    wcag32Out('  --base-url=URL   adres frontu, np. https://example.pl');
    wcag32Out('  --admin-url=URL  adres logowania panelu (opcjonalnie)');
    wcag32Out('  --with-phpunit   uruchom PHPUnit ContentBuilderTest (wymaga vendor/)');
    wcag32Out('  --json           zwroc raport jako JSON');
    wcag32Out('  --report-json=PLIK  zapisz raport JSON do pliku artefaktu');
    wcag32Out('  --report-html=PLIK  zapisz czytelny raport HTML');
    wcag32Out('  --help           pokaz pomoc');
    wcag32Out('');
    wcag32Out('Przyklad SSH:');
    wcag32Out('  cd /var/www/tipicms && php sky/cli/wcag32.php --check --http --base-url=https://example.pl');
    wcag32Out('  php sky/cli/wcag32.php --check --report-json=var/reports/wcag32.json --report-html=var/reports/wcag32.html');
}

/**
 * @return array{
 *     check: bool,
 *     http: bool,
 *     with_phpunit: bool,
 *     json: bool,
 *     help: bool,
 *     base_url: string,
 *     admin_url: string,
 *     report_json: string,
 *     report_html: string
 * }
 */
function wcag32ParseArgs(array $argv): array
{
    $options = [
        'check' => true,
        'http' => false,
        'with_phpunit' => false,
        'json' => false,
        'help' => false,
        'base_url' => '',
        'admin_url' => '',
        'report_json' => '',
        'report_html' => '',
    ];

    foreach (array_slice($argv, 1) as $arg) {
        if ($arg === '--check') {
            $options['check'] = true;
            continue;
        }
        if ($arg === '--http') {
            $options['http'] = true;
            continue;
        }
        if ($arg === '--with-phpunit') {
            $options['with_phpunit'] = true;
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
        if (str_starts_with($arg, '--base-url=')) {
            $options['base_url'] = rtrim(substr($arg, 11), '/');
            continue;
        }
        if (str_starts_with($arg, '--admin-url=')) {
            $options['admin_url'] = rtrim(substr($arg, 12), '/');
            continue;
        }
        if (str_starts_with($arg, '--report-json=')) {
            $options['report_json'] = trim(substr($arg, 14));
            if ($options['report_json'] === '') {
                throw new InvalidArgumentException('Opcja --report-json wymaga sciezki pliku.');
            }
            continue;
        }
        if (str_starts_with($arg, '--report-html=')) {
            $options['report_html'] = trim(substr($arg, 14));
            if ($options['report_html'] === '') {
                throw new InvalidArgumentException('Opcja --report-html wymaga sciezki pliku.');
            }
            continue;
        }

        throw new InvalidArgumentException('Nieznana opcja: ' . $arg);
    }

    return $options;
}

function wcag32ResolveReportPath(string $path): string
{
    if (!preg_match('/^(?:[A-Za-z]:[\\\\\/]|[\\\\\/])/', $path)) {
        return TIPI_ROOT_DIR . '/' . ltrim($path, '/\\');
    }

    return $path;
}

/**
 * @return array{name: string, status: string, detail: string}
 */
function wcag32RunCommand(string $name, array $command): array
{
    $descriptorSpec = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $process = proc_open($command, $descriptorSpec, $pipes, TIPI_ROOT_DIR);
    if (!is_resource($process)) {
        return [
            'name' => $name,
            'status' => 'fail',
            'detail' => 'Nie udalo sie uruchomic procesu.',
        ];
    }

    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]) ?: '';
    $stderr = stream_get_contents($pipes[2]) ?: '';
    fclose($pipes[1]);
    fclose($pipes[2]);

    $exitCode = proc_close($process);
    $detail = trim($stderr !== '' ? $stderr : $stdout);

    return [
        'name' => $name,
        'status' => $exitCode === 0 ? 'pass' : 'fail',
        'detail' => $detail,
    ];
}

/**
 * @return list<array{name: string, status: string, detail: string}>
 */
function wcag32RunStaticChecks(): array
{
    $phpBinary = PHP_BINARY !== '' ? PHP_BINARY : 'php';
    $checks = [
        ['Bramka regresji WCAG', [$phpBinary, 'scripts/ci/check-wcag-regressions.php']],
        ['Motyw referencyjny (ThemeAccessibilitySmoke)', [$phpBinary, 'tests/Integration/ThemeAccessibilitySmoke.php']],
        ['Panel Bootstrap 5 (AdminBootstrap5Smoke)', [$phpBinary, 'tests/Integration/AdminBootstrap5Smoke.php']],
        ['Content Builder (ContentBuilderThemeTipiSmoke)', [$phpBinary, 'tests/Integration/ContentBuilderThemeTipiSmoke.php']],
    ];

    $results = [];
    foreach ($checks as [$name, $command]) {
        $results[] = wcag32RunCommand($name, $command);
    }

    return array_merge($results, wcag32RunHtmlFixtureChecks());
}

/**
 * Walidacja struktury HTML na fixture'ach referencyjnych (bez HTTP).
 *
 * @return list<array{name: string, status: string, detail: string}>
 */
function wcag32RunHtmlFixtureChecks(): array
{
    $frontFixture = <<<'HTML'
<!DOCTYPE html>
<html lang="pl">
<head><title>TIPIcms — strona referencyjna</title></head>
<body>
<a class="tipi-skip-link" href="#main">Przejdź do treści</a>
<main id="main" tabindex="-1">
  <h1>Nagłówek</h1>
  <p>Treść</p>
  <img src="/media/example.webp" alt="Przykładowy obraz">
  <a href="/kontakt">Kontakt</a>
  <button type="button">Zapisz</button>
</main>
</body>
</html>
HTML;

    $loginFixture = <<<'HTML'
<!DOCTYPE html>
<html lang="pl">
<head><title>Logowanie - TIPI admin</title></head>
<body class="login-page">
<main id="tipi-main-content" class="login-box" tabindex="-1">
  <h1>Zaloguj się</h1>
  <img src="/design/tipi/images/logo.png" alt="TIPI admin">
  <label for="tipi-login-email">Adres e-mail</label>
  <input id="tipi-login-email" type="email" name="xemail">
  <label for="tipi-login-password">Hasło</label>
  <input id="tipi-login-password" type="password" name="xpass">
  <button type="submit">Zaloguj się</button>
</main>
</body>
</html>
HTML;

    return array_merge(
        wcag32ValidateHtmlStructure($frontFixture, 'fixture front'),
        wcag32ValidateHtmlStructure($loginFixture, 'fixture panel auth')
    );
}

/**
 * @return list<array{name: string, status: string, detail: string}>
 */
function wcag32RunPhpunitChecks(): array
{
    $vendorPhpunit = TIPI_ROOT_DIR . '/vendor/bin/phpunit';
    if (!is_file($vendorPhpunit)) {
        return [[
            'name' => 'PHPUnit ContentBuilderTest',
            'status' => 'skip',
            'detail' => 'Brak vendor/bin/phpunit — pominieto (--with-phpunit).',
        ]];
    }

    return [
        wcag32RunCommand('PHPUnit ContentBuilderTest', [
            PHP_BINARY !== '' ? PHP_BINARY : 'php',
            $vendorPhpunit,
            '--filter',
            'ContentBuilderTest',
        ]),
    ];
}

function wcag32ResolveUrl(string $baseUrl, string $location): string
{
    $location = trim($location);
    if ($location === '') {
        return $baseUrl;
    }

    if (preg_match('#^https?://#i', $location) === 1) {
        return $location;
    }

    $parts = parse_url($baseUrl);
    if (!is_array($parts)) {
        return $location;
    }

    $scheme = $parts['scheme'] ?? 'https';
    $host = $parts['host'] ?? '';
    $port = isset($parts['port']) ? ':' . $parts['port'] : '';
    $origin = $scheme . '://' . $host . $port;

    if (str_starts_with($location, '/')) {
        return $origin . $location;
    }

    $path = $parts['path'] ?? '/';
    $dir = str_contains($path, '/') ? substr($path, 0, (int) strrpos($path, '/') + 1) : '/';

    return $origin . $dir . ltrim($location, '/');
}

/**
 * @param list<string> $headers
 */
function wcag32HeaderValue(array $headers, string $name): string
{
    $needle = strtolower($name) . ':';
    foreach ($headers as $header) {
        if (str_starts_with(strtolower($header), $needle)) {
            return trim(substr($header, strlen($needle)));
        }
    }

    return '';
}

function wcag32HttpStatusOk(int $statusCode): bool
{
    return $statusCode >= 200 && $statusCode < 300;
}

/**
 * @return array{
 *     status_code: int,
 *     effective_url: string,
 *     body: string,
 *     error: string,
 *     redirects: list<array{from: string, status: int, to: string}>
 * }
 */
function wcag32FetchUrl(string $url, int $maxRedirects = 5): array
{
    $currentUrl = $url;
    /** @var list<array{from: string, status: int, to: string}> $redirects */
    $redirects = [];

    for ($attempt = 0; $attempt <= $maxRedirects; $attempt++) {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 20,
                'ignore_errors' => true,
                'follow_location' => 0,
                'header' => "User-Agent: TIPIcms-wcag32/1.0\r\nAccept: text/html\r\n",
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $body = @file_get_contents($currentUrl, false, $context);
        /** @var list<string> $headers */
        $headers = http_get_last_response_headers() ?? [];

        $statusCode = 0;
        if (isset($headers[0]) && preg_match('/\s(\d{3})\s/', $headers[0], $matches)) {
            $statusCode = (int) $matches[1];
        }

        if (
            in_array($statusCode, [301, 302, 303, 307, 308], true)
            && $attempt < $maxRedirects
        ) {
            $location = wcag32HeaderValue($headers, 'Location');
            if ($location !== '') {
                $nextUrl = wcag32ResolveUrl($currentUrl, $location);
                $redirects[] = [
                    'from' => $currentUrl,
                    'status' => $statusCode,
                    'to' => $nextUrl,
                ];
                $currentUrl = $nextUrl;
                continue;
            }
        }

        return [
            'status_code' => $statusCode,
            'effective_url' => $currentUrl,
            'body' => is_string($body) ? $body : '',
            'error' => is_string($body) ? '' : 'Nie udalo sie pobrac URL.',
            'redirects' => $redirects,
        ];
    }

    return [
        'status_code' => 0,
        'effective_url' => $currentUrl,
        'body' => '',
        'error' => 'Przekroczono limit przekierowan HTTP (' . $maxRedirects . ').',
        'redirects' => $redirects,
    ];
}

/**
 * @param array{status_code?: int, effective_url?: string, redirects?: list<array{from: string, status: int, to: string}>} $response
 */
function wcag32HttpStatusDetail(array $response): string
{
    $statusCode = (int) ($response['status_code'] ?? 0);
    $detail = 'HTTP ' . $statusCode;
    $redirects = $response['redirects'] ?? [];
    if ($redirects !== []) {
        $last = $redirects[array_key_last($redirects)];
        $detail .= ' (po przekierowaniu ' . $last['status'] . ' -> ' . ($response['effective_url'] ?? $last['to']) . ')';
    }

    return $detail;
}

/**
 * Lekka walidacja struktury HTML (EN 301 549 / WCAG 2.1 4.1.1 jako bramka jakosci).
 *
 * @return list<array{name: string, status: string, detail: string}>
 */
function wcag32ValidateHtmlStructure(string $html, string $context): array
{
    $results = [];
    $prefix = 'HTML — ' . $context;

    if (trim($html) === '') {
        return [[
            'name' => $prefix . ' — dokument',
            'status' => 'fail',
            'detail' => 'Pusta odpowiedz HTML.',
        ]];
    }

    $previous = libxml_use_internal_errors(true);
    $document = new DOMDocument();
    $loaded = $document->loadHTML(
        '<?xml encoding="UTF-8">' . $html,
        LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET
    );
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    if (!$loaded) {
        return [[
            'name' => $prefix . ' — parse',
            'status' => 'fail',
            'detail' => 'Nie udalo sie sparsowac HTML (DOMDocument).',
        ]];
    }

    $htmlElements = $document->getElementsByTagName('html');
    $lang = '';
    if ($htmlElements->length > 0) {
        $lang = trim((string) $htmlElements->item(0)?->getAttribute('lang'));
    }
    $hasLang = $lang !== '' && preg_match('/^[a-z]{2}(-[A-Za-z]+)?$/i', $lang) === 1;
    $results[] = [
        'name' => $prefix . ' — atrybut lang',
        'status' => $hasLang ? 'pass' : 'fail',
        'detail' => $hasLang ? 'lang="' . $lang . '"' : 'Brak poprawnego atrybutu lang na <html>.',
    ];

    $titles = $document->getElementsByTagName('title');
    $titleText = $titles->length > 0 ? trim(preg_replace('/\s+/', ' ', $titles->item(0)?->textContent ?? '') ?? '') : '';
    $results[] = [
        'name' => $prefix . ' — title',
        'status' => $titleText !== '' ? 'pass' : 'fail',
        'detail' => $titleText !== '' ? 'OK' : 'Brak niepustego <title>.',
    ];

    $mains = $document->getElementsByTagName('main');
    $mainCount = $mains->length;
    $results[] = [
        'name' => $prefix . ' — landmark main',
        'status' => $mainCount === 1 ? 'pass' : ($mainCount === 0 ? 'fail' : 'fail'),
        'detail' => $mainCount === 1
            ? 'Dokladnie jeden <main>.'
            : 'Oczekiwano jednego <main>, znaleziono ' . $mainCount . '.',
    ];

    $xpath = new DOMXPath($document);
    $idNodes = $xpath->query('//*[@id]');
    $seenIds = [];
    $duplicates = [];
    if ($idNodes !== false) {
        foreach ($idNodes as $node) {
            if (!$node instanceof DOMElement) {
                continue;
            }
            $id = trim($node->getAttribute('id'));
            if ($id === '') {
                continue;
            }
            if (isset($seenIds[$id])) {
                $duplicates[$id] = true;
            }
            $seenIds[$id] = true;
        }
    }
    $duplicateList = array_keys($duplicates);
    $results[] = [
        'name' => $prefix . ' — unikalne id',
        'status' => $duplicateList === [] ? 'pass' : 'fail',
        'detail' => $duplicateList === []
            ? 'Brak zduplikowanych id.'
            : 'Zduplikowane id: ' . implode(', ', array_slice($duplicateList, 0, 8)),
    ];

    $imagesWithoutAlt = 0;
    foreach ($document->getElementsByTagName('img') as $img) {
        if (!$img instanceof DOMElement) {
            continue;
        }
        if (!$img->hasAttribute('alt')) {
            $imagesWithoutAlt++;
        }
    }
    $results[] = [
        'name' => $prefix . ' — img alt',
        'status' => $imagesWithoutAlt === 0 ? 'pass' : 'fail',
        'detail' => $imagesWithoutAlt === 0
            ? 'Wszystkie <img> maja atrybut alt.'
            : 'Liczba <img> bez alt: ' . $imagesWithoutAlt,
    ];

    $emptyControls = 0;
    foreach (['a', 'button'] as $tagName) {
        foreach ($document->getElementsByTagName($tagName) as $control) {
            if (!$control instanceof DOMElement) {
                continue;
            }
            if ($tagName === 'a' && trim((string) $control->getAttribute('href')) === '') {
                continue;
            }
            $accessibleName = trim(preg_replace('/\s+/', ' ', $control->textContent) ?? '');
            if ($accessibleName === '') {
                $accessibleName = trim($control->getAttribute('aria-label'));
            }
            if ($accessibleName === '') {
                $accessibleName = trim($control->getAttribute('title'));
            }
            if ($accessibleName === '' && $control->hasAttribute('aria-labelledby')) {
                $accessibleName = 'labelledby';
            }
            if ($tagName === 'a') {
                foreach ($control->getElementsByTagName('img') as $img) {
                    if ($img instanceof DOMElement && trim($img->getAttribute('alt')) !== '') {
                        $accessibleName = 'img-alt';
                        break;
                    }
                }
            }
            if ($accessibleName === '') {
                $emptyControls++;
            }
        }
    }
    $results[] = [
        'name' => $prefix . ' — nazwy linkow/przyciskow',
        'status' => $emptyControls === 0 ? 'pass' : 'fail',
        'detail' => $emptyControls === 0
            ? 'Brak pustych nazw dostepnych.'
            : 'Elementy bez dostepnej nazwy: ' . $emptyControls,
    ];

    return $results;
}

/**
 * @return list<array{name: string, status: string, detail: string}>
 */
function wcag32RunHttpChecks(string $baseUrl, string $adminUrl): array
{
    $results = [];

    $front = wcag32FetchUrl($baseUrl . '/');
    if ($front['error'] !== '') {
        $results[] = [
            'name' => 'HTTP front — strona glowna',
            'status' => 'fail',
            'detail' => $front['error'],
        ];

        return $results;
    }

    if (!wcag32HttpStatusOk((int) $front['status_code'])) {
        $results[] = [
            'name' => 'HTTP front — status strony glownej',
            'status' => 'fail',
            'detail' => 'Oczekiwano HTTP 2xx, otrzymano ' . wcag32HttpStatusDetail($front),
        ];
    } else {
        $results[] = [
            'name' => 'HTTP front — status strony glownej',
            'status' => 'pass',
            'detail' => wcag32HttpStatusDetail($front),
        ];
    }

    $html = $front['body'];
    $semanticChecks = [
        ['HTTP front — skip-link', str_contains($html, 'tipi-skip-link') || str_contains($html, 'href="#main"')],
        ['HTTP front — landmark main id', preg_match('/<main[^>]*\sid=["\']main["\']/i', $html) === 1],
    ];

    foreach ($semanticChecks as [$name, $condition]) {
        $results[] = [
            'name' => $name,
            'status' => $condition ? 'pass' : 'fail',
            'detail' => $condition ? 'OK' : 'Brak wymaganego wzorca w HTML.',
        ];
    }

    $results = array_merge($results, wcag32ValidateHtmlStructure($html, 'front'));

    if ($adminUrl === '') {
        $results[] = [
            'name' => 'HTTP panel — logowanie',
            'status' => 'skip',
            'detail' => 'Pominieto — podaj --admin-url= aby sprawdzic formularz logowania.',
        ];

        return $results;
    }

    $login = wcag32FetchUrl($adminUrl);
    if ($login['error'] !== '') {
        $results[] = [
            'name' => 'HTTP panel — logowanie',
            'status' => 'fail',
            'detail' => $login['error'],
        ];

        return $results;
    }

    if (!wcag32HttpStatusOk((int) $login['status_code'])) {
        $results[] = [
            'name' => 'HTTP panel — status logowania',
            'status' => 'fail',
            'detail' => 'Oczekiwano HTTP 2xx, otrzymano ' . wcag32HttpStatusDetail($login),
        ];
    } else {
        $results[] = [
            'name' => 'HTTP panel — status logowania',
            'status' => 'pass',
            'detail' => wcag32HttpStatusDetail($login),
        ];
    }

    $loginHtml = $login['body'];
    foreach ([
        ['HTTP panel — etykieta e-mail', 'for="tipi-login-email"'],
        ['HTTP panel — etykieta hasla', 'for="tipi-login-password"'],
        ['HTTP panel — pole e-mail', 'id="tipi-login-email"'],
        ['HTTP panel — pole hasla', 'id="tipi-login-password"'],
    ] as [$name, $needle]) {
        $results[] = [
            'name' => $name,
            'status' => str_contains($loginHtml, $needle) ? 'pass' : 'fail',
            'detail' => str_contains($loginHtml, $needle) ? 'OK' : 'Brak wymaganego wzorca w HTML.',
        ];
    }

    $results = array_merge($results, wcag32ValidateHtmlStructure($loginHtml, 'panel logowanie'));

    return $results;
}

/**
 * @param list<array{name: string, status: string, detail: string}> $results
 */
function wcag32Summarize(array $results): array
{
    $summary = [
        'pass' => 0,
        'fail' => 0,
        'skip' => 0,
    ];

    foreach ($results as $result) {
        $summary[$result['status']] = ($summary[$result['status']] ?? 0) + 1;
    }

    return $summary;
}

/**
 * @param array<string, mixed> $report
 */
function wcag32WriteJsonReport(string $path, array $report): ?string
{
    if ($path === '') {
        return null;
    }

    $path = wcag32ResolveReportPath($path);
    $dir = dirname($path);
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return 'Nie udalo sie utworzyc katalogu raportu: ' . $dir;
    }

    $json = json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return 'Nie udalo sie zakodowac raportu JSON.';
    }

    if (file_put_contents($path, $json . PHP_EOL) === false) {
        return 'Nie udalo sie zapisac raportu JSON: ' . $path;
    }

    return null;
}

/**
 * @param array<string, mixed> $report
 */
function wcag32WriteHtmlReport(string $path, array $report): ?string
{
    if ($path === '') {
        return null;
    }

    $path = wcag32ResolveReportPath($path);
    $dir = dirname($path);
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return 'Nie udalo sie utworzyc katalogu raportu: ' . $dir;
    }

    $status = (string) ($report['status'] ?? 'UNKNOWN');
    $version = htmlspecialchars((string) ($report['tipicms_version'] ?? 'unknown'), ENT_QUOTES, 'UTF-8');
    $summary = is_array($report['summary'] ?? null) ? $report['summary'] : [];
    $pass = (int) ($summary['pass'] ?? 0);
    $fail = (int) ($summary['fail'] ?? 0);
    $skip = (int) ($summary['skip'] ?? 0);
    $generatedAt = htmlspecialchars(date('c'), ENT_QUOTES, 'UTF-8');
    $statusClass = $status === 'OK' ? 'ok' : 'fail';

    $rows = '';
    $checks = is_array($report['checks'] ?? null) ? $report['checks'] : [];
    foreach ($checks as $check) {
        if (!is_array($check)) {
            continue;
        }
        $checkStatus = strtoupper((string) ($check['status'] ?? ''));
        $name = htmlspecialchars((string) ($check['name'] ?? ''), ENT_QUOTES, 'UTF-8');
        $detail = htmlspecialchars((string) ($check['detail'] ?? ''), ENT_QUOTES, 'UTF-8');
        $rowClass = strtolower((string) ($check['status'] ?? ''));
        $rows .= '<tr class="' . $rowClass . '">'
            . '<td><span class="badge ' . $rowClass . '">' . htmlspecialchars($checkStatus, ENT_QUOTES, 'UTF-8') . '</span></td>'
            . '<td>' . $name . '</td>'
            . '<td>' . $detail . '</td>'
            . '</tr>';
    }

    $html = <<<HTML
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Raport WCAG 3.2.0 — TIPIcms {$version}</title>
  <style>
    :root { color-scheme: light; --ok:#0a7a32; --fail:#b00020; --skip:#5a6b7d; --bg:#f6f8fa; --card:#fff; --text:#15233a; --border:#dce5ee; }
    body { margin:0; font:16px/1.5 system-ui,Segoe UI,sans-serif; color:var(--text); background:var(--bg); }
    main { max-width:960px; margin:2rem auto; padding:0 1rem 3rem; }
    h1 { font-size:1.6rem; margin:0 0 .5rem; }
    .meta { color:var(--skip); margin-bottom:1.5rem; }
    .card { background:var(--card); border:1px solid var(--border); border-radius:12px; padding:1.25rem; margin-bottom:1.25rem; }
    .status { display:inline-block; padding:.35rem .75rem; border-radius:999px; font-weight:700; color:#fff; }
    .status.ok { background:var(--ok); }
    .status.fail { background:var(--fail); }
    .summary { display:flex; gap:1rem; flex-wrap:wrap; margin-top:1rem; }
    .summary span { min-width:5rem; }
    table { width:100%; border-collapse:collapse; }
    th, td { text-align:left; padding:.65rem .5rem; border-bottom:1px solid var(--border); vertical-align:top; }
    th { font-size:.85rem; text-transform:uppercase; letter-spacing:.03em; color:var(--skip); }
    .badge { display:inline-block; min-width:3.5rem; text-align:center; padding:.15rem .45rem; border-radius:6px; font-size:.8rem; font-weight:700; color:#fff; }
    .badge.pass { background:var(--ok); }
    .badge.fail { background:var(--fail); }
    .badge.skip { background:var(--skip); }
    tr.fail td { background:#fff5f5; }
    footer { margin-top:1.5rem; color:var(--skip); font-size:.9rem; }
  </style>
</head>
<body>
<main id="main" tabindex="-1">
  <h1>Raport dostępności TIPIcms 3.2.0</h1>
  <p class="meta">Narzędzie: wcag32 · Wersja repo: {$version} · Wygenerowano: {$generatedAt}</p>
  <section class="card" aria-labelledby="summary-heading">
    <h2 id="summary-heading">Podsumowanie</h2>
    <p><span class="status {$statusClass}">{$status}</span></p>
    <p class="summary">
      <span><strong>Pass:</strong> {$pass}</span>
      <span><strong>Fail:</strong> {$fail}</span>
      <span><strong>Skip:</strong> {$skip}</span>
    </p>
  </section>
  <section class="card" aria-labelledby="checks-heading">
    <h2 id="checks-heading">Wyniki kontroli</h2>
    <table>
      <thead>
        <tr><th>Status</th><th>Kontrola</th><th>Szczegóły</th></tr>
      </thead>
      <tbody>
        {$rows}
      </tbody>
    </table>
  </section>
  <footer>
    Raport automatyczny Accessible Foundation. Nie zastępuje audytu ręcznego WCAG 2.2 A/AA ani testów z technologiami asystującymi.
  </footer>
</main>
</body>
</html>
HTML;

    if (file_put_contents($path, $html) === false) {
        return 'Nie udalo sie zapisac raportu HTML: ' . $path;
    }

    return null;
}

try {
    $options = wcag32ParseArgs($argv);
} catch (InvalidArgumentException $exception) {
    wcag32Err($exception->getMessage());
    wcag32Usage();
    exit(1);
}

if ($options['help']) {
    wcag32Usage();
    exit(0);
}

if ($options['http'] && $options['base_url'] === '') {
    wcag32Err('Opcja --http wymaga --base-url=.');
    exit(1);
}

/** @var list<array{name: string, status: string, detail: string}> $results */
$results = [];

if ($options['check']) {
    $results = array_merge($results, wcag32RunStaticChecks());
}

if ($options['with_phpunit']) {
    $results = array_merge($results, wcag32RunPhpunitChecks());
}

if ($options['http']) {
    $results = array_merge($results, wcag32RunHttpChecks($options['base_url'], $options['admin_url']));
}

$summary = wcag32Summarize($results);
$version = is_file(TIPI_ROOT_DIR . '/VERSION')
    ? trim((string) file_get_contents(TIPI_ROOT_DIR . '/VERSION'))
    : 'unknown';

$report = [
    'tool' => 'wcag32',
    'tipicms_version' => $version,
    'status' => ($summary['fail'] ?? 0) > 0 ? 'FAIL' : 'OK',
    'summary' => $summary,
    'checks' => $results,
];

$reportWriteError = wcag32WriteJsonReport($options['report_json'], $report);
if ($reportWriteError !== null) {
    wcag32Err($reportWriteError);
}

$htmlWriteError = wcag32WriteHtmlReport($options['report_html'], $report);
if ($htmlWriteError !== null) {
    wcag32Err($htmlWriteError);
}

if ($options['json']) {
    echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
} else {
    wcag32Out('TIPIcms 3.2.0 — weryfikacja dostepnosci');
    wcag32Out('Wersja repo: ' . $version);
    wcag32Out('Status: ' . $report['status']);
    wcag32Out('Pass: ' . $summary['pass'] . ', Fail: ' . $summary['fail'] . ', Skip: ' . $summary['skip']);
    wcag32Out('');

    foreach ($results as $result) {
        $prefix = strtoupper($result['status']);
        wcag32Out('[' . $prefix . '] ' . $result['name']);
        if ($result['detail'] !== '' && $result['status'] !== 'pass') {
            wcag32Out('       ' . $result['detail']);
        }
    }

    if ($options['report_json'] !== '') {
        wcag32Out('');
        wcag32Out('Raport JSON: ' . wcag32ResolveReportPath($options['report_json']));
    }
    if ($options['report_html'] !== '') {
        wcag32Out('Raport HTML: ' . wcag32ResolveReportPath($options['report_html']));
    }
}

exit(($summary['fail'] ?? 0) > 0 || $reportWriteError !== null || $htmlWriteError !== null ? 1 : 0);
