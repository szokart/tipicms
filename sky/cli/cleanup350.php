<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

/**
 * Usuwa pliki wycofane w 3.5.0. Aktualizacja plikowa nie kasuje starych plików.
 *
 *   php sky/cli/cleanup350.php          # podgląd
 *   php sky/cli/cleanup350.php --yes    # usunięcie
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Dostęp tylko z CLI.');
}

$obsolete = [
    'cache_diag_web.php',
    'tipiadmin/panel/plugins/ckeditor/plugins/imageuploader/check_permission.php',
    'tipiadmin/panel/plugins/ckeditor/plugins/imageuploader/create.php',
    'tipiadmin/panel/plugins/ckeditor/plugins/imageuploader/function.php',
    'tipiadmin/panel/plugins/ckeditor/plugins/imageuploader/imgbrowser.php',
    'tipiadmin/panel/plugins/ckeditor/plugins/imageuploader/imgdelete.php',
    'tipiadmin/panel/plugins/ckeditor/plugins/imageuploader/imgupload.php',
    'tipiadmin/panel/plugins/ckeditor/plugins/imageuploader/login.php',
    'tipiadmin/panel/plugins/ckeditor/plugins/imageuploader/loginindex.php',
    'tipiadmin/panel/plugins/ckeditor/plugins/imageuploader/logout.php',
    'tipiadmin/panel/plugins/ckeditor/plugins/imageuploader/new.php',
    'tipiadmin/panel/plugins/ckeditor/plugins/imageuploader/pluginconfig.php',
];

$delete = in_array('--yes', $argv, true);
$failed = 0;
foreach ($obsolete as $relative) {
    $path = TIPI_ROOT_DIR . '/' . $relative;
    if (!is_file($path)) {
        continue;
    }
    if (!$delete) {
        echo 'do usunięcia: ', $relative, PHP_EOL;
        continue;
    }
    if (unlink($path)) {
        echo 'usunięto: ', $relative, PHP_EOL;
    } else {
        echo 'BŁĄD: ', $relative, PHP_EOL;
        $failed++;
    }
}

echo $delete ? 'Zakończono.' : 'Podgląd. Dodaj --yes, aby usunąć.', PHP_EOL;
exit($failed === 0 ? 0 : 1);
