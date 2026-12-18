<?php

declare(strict_types=1);

/**
 * Kompatybilność wsteczna: historyczny plik image.class.php na niektórych wdrożeniach
 * duplikował klasę TipiImage z tipiimage.php. Od 3.0.0 ten plik tylko deleguje.
 */
if (!class_exists('TipiImage', false)) {
    require_once __DIR__ . '/tipiimage.php';
}
