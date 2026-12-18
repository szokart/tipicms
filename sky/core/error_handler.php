<?php

if (!function_exists('tipi_normalize_debug_flag')) {
    function tipi_normalize_debug_flag($value): ?bool
    {
        if ($value === null || $value === '') {
            return null;
        }

        $normalized = strtolower(trim((string) $value));
        if (in_array($normalized, ['1', 'true', 'on', 'yes', 'y', 'dev', 'development', 'local'], true)) {
            return true;
        }

        if (in_array($normalized, ['0', 'false', 'off', 'no', 'n', 'prod', 'production'], true)) {
            return false;
        }

        return null;
    }
}

if (!function_exists('tipi_is_local_runtime')) {
    function tipi_is_local_runtime(): bool
    {
        if (PHP_SAPI === 'cli') {
            return true;
        }

        $hosts = [
            strtolower((string) ($_SERVER['HTTP_HOST'] ?? '')),
            strtolower((string) ($_SERVER['SERVER_NAME'] ?? '')),
        ];
        foreach ($hosts as $host) {
            if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
                return true;
            }
        }

        $addresses = [
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            (string) ($_SERVER['SERVER_ADDR'] ?? ''),
        ];

        foreach ($addresses as $address) {
            if (in_array($address, ['127.0.0.1', '::1'], true)) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('tipi_resolve_debug_mode')) {
    function tipi_resolve_debug_mode(): bool
    {
        if (defined('TIPI_DEBUG')) {
            return (bool) TIPI_DEBUG;
        }

        foreach (['TIPI_DEBUG', 'APP_DEBUG'] as $envName) {
            $flag = tipi_normalize_debug_flag(getenv($envName));
            if ($flag !== null) {
                return $flag;
            }
        }

        foreach (['TIPI_ENV', 'APP_ENV'] as $envName) {
            $flag = tipi_normalize_debug_flag(getenv($envName));
            if ($flag !== null) {
                return $flag;
            }
        }

        return tipi_is_local_runtime();
    }
}

if (!function_exists('tipi_bootstrap_error_mode')) {
    function tipi_bootstrap_error_mode(?bool $debugMode = null): bool
    {
        $debugMode = $debugMode ?? tipi_resolve_debug_mode();

        if (!defined('TIPI_DEBUG')) {
            define('TIPI_DEBUG', $debugMode);
        }

        ini_set('display_errors', $debugMode ? '1' : '0');
        ini_set('display_startup_errors', $debugMode ? '1' : '0');
        ini_set('log_errors', '1');

        $errorLevel = E_ALL;
        if (!$debugMode) {
            $errorLevel &= ~E_DEPRECATED;
            $errorLevel &= ~E_USER_DEPRECATED;
        }

        error_reporting($errorLevel);

        return $debugMode;
    }
}

if (!function_exists('tipi_init_error_handler')) {
    function tipi_init_error_handler(string $baseDir, ?bool $displayErrors = null): void
    {
        $displayErrors = tipi_bootstrap_error_mode($displayErrors);

        static $registered = false;
        if ($registered) {
            return;
        }
        $registered = true;

        $root = rtrim($baseDir, '/\\');
        $logDir = $root . '/var/log';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }

        $logFile = $logDir . '/tipi-' . date('Y-m-d') . '.log';

        set_error_handler(function (int $severity, string $message, string $file = '', int $line = 0) {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            throw new ErrorException($message, 0, $severity, $file, $line);
        });

        $safeLogWrite = function (string $payload) use ($logFile): void {
            // Avoid recursive fatal errors when local log file is not writable on a new server.
            $written = false;
            try {
                $written = @file_put_contents($logFile, $payload, FILE_APPEND) !== false;
            } catch (Throwable $ignored) {
                $written = false;
            }

            if (!$written) {
                error_log($payload);
            }
        };

        $logException = function (Throwable $e, bool $displayErrors) use ($safeLogWrite): void {
            $payload = '[' . date('Y-m-d H:i:s') . '] ' . get_class($e) . ': ' . $e->getMessage();
            $payload .= ' in ' . $e->getFile() . ':' . $e->getLine();
            $request = $_SERVER['REQUEST_URI'] ?? 'cli';
            $payload .= ' | uri=' . $request;
            $payload .= "\n" . $e->getTraceAsString() . "\n\n";
            $safeLogWrite($payload);

            if ($displayErrors) {
                echo nl2br(htmlentities($payload, ENT_QUOTES, 'UTF-8'));
            } else {
                http_response_code(500);
                echo 'An error occurred.';
            }
        };

        set_exception_handler(function (Throwable $e) use ($logException, $displayErrors) {
            $logException($e, $displayErrors);
        });

        register_shutdown_function(function () use ($logFile, $displayErrors, $logException): void {
            $error = error_get_last();
            if ($error && in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_PARSE], true)) {
                $e = new ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']);
                $logException($e, $displayErrors);
            }
        });
    }
}
