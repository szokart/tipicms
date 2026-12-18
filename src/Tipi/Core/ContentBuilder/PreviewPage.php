<?php

declare(strict_types=1);

namespace Tipi\Core\ContentBuilder;

final class PreviewPage
{
    /**
     * @param array<string, mixed> $document
     * @param list<string> $styleUrls
     */
    public static function render(array $document, array $styleUrls = [], string $profile = 'bootstrap_3'): string
    {
        $links = '';
        foreach ($styleUrls as $styleUrl) {
            $styleUrl = (string) $styleUrl;
            if (!Sanitizer::isSafeUrl($styleUrl)) {
                continue;
            }
            $links .= '<link rel="stylesheet" href="'
                . htmlspecialchars($styleUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">';
        }

        $profile = $profile === 'bootstrap_5' ? 'bootstrap_5' : 'bootstrap_3';
        $content = Renderer::render($document, $profile);
        return '<!doctype html><html lang="pl"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . $links
            . '<style>body{margin:0;padding:20px;background:#fff}.tipi-builder-image img{max-width:100%;height:auto}</style>'
            . '</head><body><main class="tipi-builder-preview-content">'
            . ($content !== '' ? $content : '<p style="color:#64748b">Brak blokow do podgladu.</p>')
            . '</main></body></html>';
    }
}
