<?php

declare(strict_types=1);

/**
 * Skaner konstrukcji przestarzałych w PHP 8.4/8.5.
 *
 * Użycie: php scripts/ci/check-php85.php [katalog ...]
 * Bez argumentów sprawdza kod rdzenia. Dla warstwy klienta:
 *   php scripts/ci/check-php85.php tipi/local tipiadmin/tipi/local design/<klient>
 *
 * Analiza tokenów nie wykrywa problemów zależnych od wartości w czasie
 * działania (np. null jako klucz tablicy) - te pokaże log z E_DEPRECATED.
 */

$root = dirname(__DIR__, 2);
$targets = array_slice($argv, 1);
if ($targets === []) {
    $targets = ['index.php', 'install.php', 'sky', 'src', 'tipi/core', 'tipiadmin/index.php', 'tipiadmin/sky', 'tipiadmin/tipi/core', 'tipiadmin/panel', 'design/tipi'];
}

$functions = [
    'curl_close' => 'curl_close() przestarzałe w 8.5 (nic nie robi)',
    'curl_share_close' => 'curl_share_close() przestarzałe w 8.5',
    'finfo_close' => 'finfo_close() przestarzałe w 8.5',
    'imagedestroy' => 'imagedestroy() przestarzałe w 8.5 (nic nie robi)',
    'xml_parser_free' => 'xml_parser_free() przestarzałe w 8.5',
    'mysqli_execute' => 'mysqli_execute() przestarzałe w 8.5',
    'utf8_encode' => 'utf8_encode() przestarzałe od 8.2',
    'utf8_decode' => 'utf8_decode() przestarzałe od 8.2',
    'strftime' => 'strftime() przestarzałe od 8.1',
    'gmstrftime' => 'gmstrftime() przestarzałe od 8.1',
    'lcg_value' => 'lcg_value() przestarzałe w 8.4',
    'create_function' => 'create_function() usunięte w 8.0',
];
$methods = [
    'setaccessible' => 'Reflection*::setAccessible() przestarzałe w 8.5',
];
$constants = [
    'e_strict' => 'E_STRICT przestarzałe w 8.4',
    'filter_sanitize_string' => 'FILTER_SANITIZE_STRING przestarzałe od 8.1',
    'date_rfc7231' => 'DATE_RFC7231 przestarzałe w 8.5',
];

/** @return iterable<string> */
function phpFiles(string $path): iterable
{
    if (is_file($path)) {
        yield $path;
        return;
    }
    if (!is_dir($path)) {
        return;
    }
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if ($file->isFile() && strtolower($file->getExtension()) === 'php') {
            yield $file->getPathname();
        }
    }
}

// Warstwy lokalne sprawdzamy tylko na wyraźne życzenie (argumenty).
$skip = array_slice($argv, 1) === [] ? '#/sky/local/#' : null;

$findings = [];
$checked = 0;
foreach ($targets as $target) {
    $path = is_file($target) || is_dir($target) ? $target : $root . '/' . $target;
    foreach (phpFiles($path) as $file) {
        if ($skip !== null && preg_match($skip, str_replace('\\', '/', $file)) === 1) {
            continue;
        }
        $checked++;
        $tokens = array_values(array_filter(
            PhpToken::tokenize((string) file_get_contents($file)),
            static fn (PhpToken $token): bool => !$token->is([T_WHITESPACE, T_COMMENT, T_DOC_COMMENT])
        ));
        $report = static function (int $line, string $message) use (&$findings, $file, $root): void {
            $findings[] = str_replace([$root . '/', '\\'], ['', '/'], $file) . ':' . $line . ' ' . $message;
        };
        $backtickOpen = false;
        $pendingCase = null;

        foreach ($tokens as $i => $token) {
            $previous = $tokens[$i - 1] ?? null;
            $next = $tokens[$i + 1] ?? null;

            if ($token->id === ord('`')) {
                if (!$backtickOpen) {
                    $report($token->line, 'operator backtick przestarzały w 8.5');
                }
                $backtickOpen = !$backtickOpen;
            }
            if (preg_match('/^\(\s*(boolean|integer|double|binary)\s*\)$/i', $token->text) === 1) {
                $report($token->line, 'niekanoniczne rzutowanie ' . $token->text . ' przestarzałe w 8.5');
            }
            if ($token->is(T_CASE) && !($previous !== null && $previous->text === '::')) {
                $pendingCase = 0;
                continue;
            }
            if ($pendingCase !== null) {
                if ($token->text === '(' || $token->text === '[' || $token->text === '?') {
                    $pendingCase++;
                } elseif ($token->text === ')' || $token->text === ']') {
                    $pendingCase--;
                } elseif ($token->text === ':') {
                    if ($pendingCase === 0) {
                        $pendingCase = null;
                    } else {
                        $pendingCase--;
                    }
                } elseif ($token->text === ';' || $token->text === '=') {
                    // "case X = 1;" i "case X;" w enum są poprawne.
                    $isEnumCase = $token->text === '=' || ($previous !== null && $previous->is(T_STRING)
                        && isset($tokens[$i - 2]) && $tokens[$i - 2]->is(T_CASE)
                        && preg_match('/\benum\s+\w+/i', (string) file_get_contents($file)) === 1);
                    if (!$isEnumCase) {
                        $report($token->line, 'case zakończony średnikiem przestarzały w 8.5');
                    }
                    $pendingCase = null;
                }
            }

            $name = strtolower(ltrim($token->text, '\\'));
            if ($token->is([T_STRING, T_NAME_FULLY_QUALIFIED])) {
                $isMember = $previous !== null && $previous->is([T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION]);
                $isCall = $next !== null && $next->text === '(';
                if (!$isMember && $isCall && isset($functions[$name])) {
                    $report($token->line, $functions[$name]);
                }
                if ($isMember && $isCall && isset($methods[$name])) {
                    $report($token->line, $methods[$name]);
                }
                if (!$isMember && isset($constants[$name])) {
                    $report($token->line, $constants[$name]);
                }
                if ($name === 'mysql_attr_init_command' || (str_starts_with($name, 'mysql_attr_') && $previous !== null && $previous->is(T_DOUBLE_COLON) && strtolower($tokens[$i - 2]->text ?? '') === 'pdo')) {
                    if (($tokens[$i - 2]->text ?? '') === 'PDO') {
                        $report($token->line, 'PDO::' . $token->text . ' przestarzałe w 8.5 (użyj Pdo\\Mysql::' . substr($token->text, 6) . ')');
                    }
                }
            }
            if ($token->is(T_VARIABLE) && $token->text === '$http_response_header') {
                $report($token->line, '$http_response_header przestarzałe w 8.5 (http_get_last_response_headers())');
            }
        }
    }
}

sort($findings);
foreach ($findings as $finding) {
    echo $finding, PHP_EOL;
}
echo 'Sprawdzono plików: ', $checked, ', uwag: ', count($findings), PHP_EOL;
exit($findings === [] ? 0 : 1);
