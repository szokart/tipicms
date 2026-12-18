<?php

/**
 * Global helper functions for the application
 */

if (!function_exists('dd')) {
    /**
     * Dump and die helper function
     */
    function dd(...$vars): void {
        foreach ($vars as $var) {
            var_dump($var);
        }
        die();
    }
}

if (!function_exists('sanitize_string')) {
    /**
     * Sanitize string input
     */
    function sanitize_string(string $input): string {
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('format_date')) {
    /**
     * Format date helper
     */
    function format_date(string $date, string $format = 'Y-m-d H:i:s'): string {
        return date($format, strtotime($date));
    }
}

if (!function_exists('app_url')) {
    /**
     * Generate application URL
     */
    function app_url(string $path = ''): string {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $protocol . '://' . $host . '/' . ltrim($path, '/');
    }
}

if (!function_exists('e')) {
    /**
     * Escape HTML output (UTF-8)
     */
    function e(mixed $value): string
    {
        if (class_exists(\Tipi\Core\Escape::class)) {
            return \Tipi\Core\Escape::html($value);
        }

        if ($value === null) {
            return '';
        }

        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('tipi_container')) {
    function tipi_container(): \Tipi\Core\Container
    {
        return \Tipi\Core\CoreServices::register();
    }
}