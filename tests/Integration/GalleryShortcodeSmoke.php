<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/sky/core/wind.php';
require_once dirname(__DIR__, 2) . '/src/Tipi/Core/ContentBuilder/WidgetRegistry.php';

$loader = new ReflectionMethod(Wind::class, 'loadGalleryClass');
if ($loader->invoke(null) !== true || !class_exists('Gallery', false)) {
    fwrite(STDERR, "Shortcode galerii nie załadował klasy Gallery.\n");
    exit(1);
}

\Tipi\Core\ContentBuilder\WidgetRegistry::boot(dirname(__DIR__, 2));
if (!isset(\Tipi\Core\ContentBuilder\WidgetRegistry::schemas()['gallery'])) {
    fwrite(STDERR, "Widget galerii nie jest dostępny w Builderze.\n");
    exit(1);
}

echo "Gallery shortcode smoke OK\n";
