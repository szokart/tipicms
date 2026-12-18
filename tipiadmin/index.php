<?php
require_once dirname(__DIR__) . '/sky/core/error_handler.php';
tipi_bootstrap_error_mode();
ob_start();

function tipiadmin_is_installed(string $rootDir): bool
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

$rootDir = dirname(__DIR__);

// Update z 2.2.0 nie moze blokowac starszych instalacji tylko dlatego,
// ze nie posiadaja nowego pliku .installed wygenerowanego przez instalator.
if (!tipiadmin_is_installed($rootDir)) {
	header('Location: /install.php', true, 302);
	exit;
}

if (!function_exists('tipiadmin_log_runtime_error')) {
	function tipiadmin_log_runtime_error(string $message): void
	{
		$logFile = __DIR__ . '/logs/admin_errors.log';
		$line = '[' . date('d-M-Y H:i:s') . ' Europe/Warsaw] ' . $message . PHP_EOL;
		@file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
		error_log($message);
	}
}

set_exception_handler(function (Throwable $e): void {
	tipiadmin_log_runtime_error('TIPIadmin uncaught exception: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
	if (!headers_sent()) {
		http_response_code(500);
	}
	echo 'Wystapil blad aplikacji. Szczegoly zapisano w logu admina.';
});

register_shutdown_function(function (): void {
	$error = error_get_last();
	if ($error === null) {
		return;
	}

	$fatalTypes = array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR);
	if (in_array($error['type'], $fatalTypes, true)) {
		tipiadmin_log_runtime_error('TIPIadmin fatal error: ' . $error['message'] . ' in ' . $error['file'] . ':' . $error['line']);

		// Wyrzuc bufor (jesli zostal pusty po fatalu) i pokaz komunikat zamiast bialej strony.
		while (ob_get_level() > 0) {
			@ob_end_clean();
		}
		if (!headers_sent()) {
			http_response_code(500);
			header('Content-Type: text/html; charset=utf-8');
		}

		$displayErrors = filter_var(ini_get('display_errors'), FILTER_VALIDATE_BOOLEAN);
		echo '<!DOCTYPE html><meta charset="utf-8"><title>TIPIadmin - blad krytyczny</title>';
		echo '<div style="font-family:sans-serif;padding:24px;max-width:900px;margin:24px auto;border:1px solid #c33;background:#fff5f5;color:#222;">';
		echo '<h2 style="color:#c33;margin-top:0">Wystapil blad aplikacji TIPIadmin</h2>';
		if ($displayErrors) {
			echo '<p><strong>' . htmlspecialchars($error['message']) . '</strong></p>';
			echo '<p><code>' . htmlspecialchars($error['file']) . ':' . (int) $error['line'] . '</code></p>';
		} else {
			echo '<p>Szczegoly zapisano w <code>tipiadmin/logs/admin_errors.log</code>.</p>';
		}
		echo '<p><a href="javascript:history.back()">&laquo; Wroc</a></p>';
		echo '</div>';
	}
});

define('ROOT_DIR', dirname(__DIR__) . '/');

// Start session
require_once $rootDir . '/src/Tipi/Security/SessionCookie.php';
require_once $rootDir . '/src/Tipi/Security/CsrfNonce.php';
\Tipi\Security\SessionCookie::startSession();
\Tipi\Security\CsrfNonce::get();

// Set Charset and content type
header('Content-Type: text/html; charset=utf-8');

include_once __DIR__ . "/sky/ini.php";
// @ tłumi E_NOTICE/E_WARNING gdy upload.php wyczyścił wszystkie bufory przed exit().
@ob_end_flush();
