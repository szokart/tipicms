<?php

declare(strict_types=1);

/**
 * TIPIcms - Security HTTP Headers
 *
 * Centralny punkt wysylki naglowkow bezpieczenstwa. Wywolywany w bootstrapach
 * (sky/air.php, tipiadmin/sky/air.php) zaraz po zaladowaniu konfiguracji.
 *
 * @since 2.2.0
 */

if (!function_exists('tipi_send_security_headers')) {

    function tipi_security_setting(string $name, string $default = ''): string
    {
        if (defined($name)) {
            return (string) constant($name);
        }

        $value = getenv($name);
        if ($value !== false) {
            return (string) $value;
        }

        return $default;
    }

    function tipi_build_csp_policy(bool $isAdmin = false): string
    {
        $parts = [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https:",
            "style-src 'self' 'unsafe-inline' https:",
            "img-src 'self' data: https:",
            "font-src 'self' data: https:",
            "connect-src 'self' https:",
            "base-uri 'self'",
            "form-action 'self'",
        ];

        if ($isAdmin) {
            $parts[] = "frame-ancestors 'self'";
        }

        $reportUri = trim(tipi_security_setting('TIPI_CSP_REPORT_URI', ''));
        if ($reportUri !== '') {
            $parts[] = 'report-uri ' . $reportUri;
        }

        return implode('; ', $parts);
    }

    /**
     * Wysyla zestaw naglowkow bezpieczenstwa. Bezpiecznie ignorowany,
     * gdy naglowki zostaly juz wyslane (np. uruchomienie z CLI).
     *
     * @param bool $isAdmin Czy jest to panel administracyjny (wlacza HSTS jesli HTTPS).
     */
    function tipi_send_security_headers(bool $isAdmin = false): void
    {
        if (headers_sent() || PHP_SAPI === 'cli') {
            return;
        }

        // Ochrona przed sniffowaniem typu MIME
        header('X-Content-Type-Options: nosniff');

        // Ochrona przed clickjackingiem - zezwol tylko na ramki z tej samej domeny
        header('X-Frame-Options: SAMEORIGIN');

        // Ograniczenie referera (RODO friendly)
        header('Referrer-Policy: strict-origin-when-cross-origin');

        // Wylaczamy legacy XSS-Auditor (powodowal vulny w starych przegladarkach)
        header('X-XSS-Protection: 0');

        // Ograniczenie API dostepnych dla strony
        header('Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=()');

        // HSTS tylko gdy serwujemy po HTTPS (inaczej bywa szkodliwe)
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443');
        if ($https) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }

        $cspMode = strtolower(trim(tipi_security_setting('TIPI_CSP_MODE', 'report-only')));
        if ($cspMode !== 'off') {
            $headerName = $cspMode === 'enforce'
                ? 'Content-Security-Policy'
                : 'Content-Security-Policy-Report-Only';

            header($headerName . ': ' . tipi_build_csp_policy($isAdmin));
        }
    }
}
