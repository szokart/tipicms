<?php

declare(strict_types=1);

use Tipi\Core\ContentBuilder\Document;
use Tipi\Core\ContentBuilder\MediaLibrary;
use Tipi\Core\ContentBuilder\Renderer;
use Tipi\Core\ContentBuilder\Sanitizer;
use Tipi\Security\RateLimiter;

$root = dirname(__DIR__, 2);
require_once $root . '/src/Tipi/Core/ContentBuilder/BlockType.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/TextBlock.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/ImageBlock.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/HeadingBlock.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/ButtonBlock.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/SpacerBlock.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/EmbedBlock.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/DownloadBlock.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/FaqBlock.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/WidgetRegistry.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/WidgetBlock.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/BlockRegistry.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/Document.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/Sanitizer.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/Renderer.php';
require_once $root . '/src/Tipi/Core/ContentBuilder/MediaLibrary.php';
require_once $root . '/src/Tipi/Security/RateLimiter.php';

function securityExpect(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

$html = Renderer::render(['rows' => [[
    'settings' => [
        'background_image' => '/media/content/bg.jpg);color:red',
        'theme_class' => 'attacker-class',
        'anchor' => '" onclick="alert(1)',
    ],
    'columns' => [[
        'width' => 12,
        'blocks' => [[
            'type' => 'text',
            'content' => '<p onclick="alert(1)">OK</p><script>alert(2)</script><a href="javascript:alert(3)">X</a>',
        ], [
            'type' => 'image',
            'src' => 'data:image/svg+xml,unsafe',
        ]],
    ]],
]]]);

foreach ([' onclick=', '<script', 'javascript:', 'data:image', 'attacker-class', 'color:red'] as $unsafe) {
    securityExpect(!str_contains($html, $unsafe), 'renderer odrzuca ' . $unsafe);
}
securityExpect(str_contains($html, '<p>OK</p>'), 'renderer zachowuje bezpieczny tekst');
securityExpect(!Sanitizer::isSafeUrl('javascript:alert(1)'), 'javascript URL jest odrzucony');

$normalized = Document::normalize(['rows' => [[
    'settings' => ['hidden' => ['xs', 'invalid'], 'theme_class' => 'invalid'],
    'columns' => [['width' => 12, 'blocks' => [['type' => 'unknown']]]],
]]]);
securityExpect($normalized['rows'][0]['settings']['hidden'] === ['xs'], 'allowlista breakpointow');
securityExpect($normalized['rows'][0]['settings']['theme_class'] === '', 'allowlista klas motywu');
securityExpect($normalized['rows'][0]['columns'][0]['blocks'] === [], 'nieznany blok jest odrzucony');

$mediaRoot = sys_get_temp_dir() . '/tipicms-security-media-' . bin2hex(random_bytes(4));
mkdir($mediaRoot . '/media/content/2026/06', 0775, true);
$traversalBlocked = false;
try {
    (new MediaLibrary($mediaRoot))->delete('/media/content/../../outside.jpg');
} catch (RuntimeException) {
    $traversalBlocked = true;
}
securityExpect($traversalBlocked, 'path traversal biblioteki jest blokowany');
rmdir($mediaRoot . '/media/content/2026/06');
rmdir($mediaRoot . '/media/content/2026');
rmdir($mediaRoot . '/media/content');
rmdir($mediaRoot . '/media');
rmdir($mediaRoot);

$rateRoot = sys_get_temp_dir() . '/tipicms-security-rate-' . bin2hex(random_bytes(4));
$limiter = new RateLimiter($rateRoot);
$limiter->hit('upload-user-7', 60);
$limiter->hit('upload-user-7', 60);
securityExpect($limiter->tooManyAttempts('upload-user-7', 2, 60), 'rate-limit blokuje po limicie');
$limiter->clear('upload-user-7');
rmdir($rateRoot);

echo "Content Builder security smoke OK\n";
