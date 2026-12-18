<?php

declare(strict_types=1);

namespace Tipi\Core\ContentBuilder;

final class Renderer
{
    /**
     * @param array<string, mixed> $document
     */
    public static function render(
        array $document,
        string $profile = 'bootstrap_3',
        ?BlockRegistry $registry = null
    ): string {
        $registry ??= BlockRegistry::defaults();
        $document = Document::normalize($document);
        if ($document['rows'] === []) {
            return '';
        }

        $html = '<div class="tipi-content-builder" data-renderer="'
            . htmlspecialchars($profile, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">';
        $html .= self::visibilityStyles();

        foreach ($document['rows'] as $row) {
            $settings = is_array($row['settings'] ?? null) ? $row['settings'] : [];
            $container = in_array(($settings['container'] ?? ''), ['container', 'container-fluid'], true)
                ? (string) $settings['container'] : '';
            if ($container !== '') {
                $html .= '<div class="' . $container . '">';
            }
            $rowClasses = 'row tipi-builder-row tipi-row-spacing-' . ($settings['spacing'] ?? 'none')
                . ' tipi-row-align-' . ($settings['align'] ?? 'stretch');
            $rowClasses .= self::settingsClasses($settings);
            $rowStyles = ['display:flex', 'flex-wrap:wrap'];
            $alignment = ['start' => 'flex-start', 'center' => 'center', 'end' => 'flex-end', 'stretch' => 'stretch'];
            $rowStyles[] = 'align-items:' . ($alignment[$settings['align'] ?? 'stretch'] ?? 'stretch');
            $spacing = ['sm' => 8, 'md' => 16, 'lg' => 32][$settings['spacing'] ?? 'none'] ?? 0;
            if ($spacing > 0) {
                $rowStyles[] = 'padding-top:' . $spacing . 'px';
                $rowStyles[] = 'padding-bottom:' . $spacing . 'px';
            }
            if (($settings['background_color'] ?? '') !== '') {
                $rowStyles[] = 'background-color:' . $settings['background_color'];
            }
            $backgroundImage = (string) ($settings['background_image'] ?? '');
            if ($backgroundImage !== '' && Sanitizer::isSafeUrl($backgroundImage, true) && self::safeCssUrl($backgroundImage)) {
                $rowStyles[] = 'background-image:url(&quot;'
                    . htmlspecialchars($backgroundImage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '&quot;)';
                $rowStyles[] = 'background-repeat:no-repeat';
                $rowStyles[] = 'background-size:' . ($settings['background_size'] ?? 'cover');
                $rowStyles[] = 'background-position:' . ($settings['background_position'] ?? 'center');
            }
            $anchor = (string) ($settings['anchor'] ?? '');
            $html .= '<div' . ($anchor !== '' ? ' id="' . htmlspecialchars($anchor, ENT_QUOTES, 'UTF-8') . '"' : '')
                . ' class="' . htmlspecialchars($rowClasses, ENT_QUOTES, 'UTF-8') . '" style="'
                . implode(';', $rowStyles) . '">';
            foreach ($row['columns'] as $column) {
                $columnSettings = is_array($column['settings'] ?? null) ? $column['settings'] : [];
                $columnStyles = [];
                $columnAlignment = ['start' => 'flex-start', 'center' => 'center', 'end' => 'flex-end', 'stretch' => 'stretch'];
                if (isset($columnAlignment[$columnSettings['vertical_align'] ?? ''])) {
                    $columnStyles[] = 'align-self:' . $columnAlignment[$columnSettings['vertical_align']];
                }
                if ((int) ($columnSettings['mobile_order'] ?? 0) > 0) {
                    $columnStyles[] = 'order:' . (int) $columnSettings['mobile_order'];
                }
                $columnClass = self::columnClass($column, $profile) . self::settingsClasses($columnSettings);
                $html .= '<div class="' . htmlspecialchars($columnClass, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"'
                    . ($columnStyles !== [] ? ' style="' . implode(';', $columnStyles) . '"' : '') . '>';
                foreach ($column['blocks'] as $block) {
                    $html .= $registry->render($block, $profile);
                }
                $html .= '</div>';
            }
            $html .= '</div>';
            if ($container !== '') {
                $html .= '</div>';
            }
        }

        return $html . '</div>';
    }

    /**
     * @param array<string, mixed> $column
     */
    private static function columnClass(array $column, string $profile): string
    {
        $baseWidth = max(1, min(12, (int) ($column['width'] ?? 12)));
        $widths = is_array($column['widths'] ?? null) ? $column['widths'] : [];

        if ($profile === 'bootstrap_5') {
            $classes = ['col-' . self::widthFor($widths, 'xs', $baseWidth)];
            foreach (['sm', 'md', 'lg', 'xl', 'xxl'] as $breakpoint) {
                $classes[] = 'col-' . $breakpoint . '-' . self::widthFor($widths, $breakpoint, $baseWidth);
            }
            $classes[] = 'tipi-builder-column';
            return implode(' ', $classes);
        }

        $classes = [
            'col-xs-' . self::widthFor($widths, 'xs', $baseWidth),
            'col-sm-' . self::widthFor($widths, 'sm', $baseWidth),
            'col-md-' . self::widthFor($widths, 'md', $baseWidth),
            'col-lg-' . self::widthFor($widths, 'lg', $baseWidth),
            'tipi-builder-column',
        ];

        return implode(' ', $classes);
    }

    /**
     * @param array<string, int> $widths
     */
    private static function widthFor(array $widths, string $breakpoint, int $fallback): int
    {
        $width = (int) ($widths[$breakpoint] ?? $fallback);
        return max(1, min(12, $width));
    }

    /** @param array<string, mixed> $settings */
    private static function settingsClasses(array $settings): string
    {
        $classes = [];
        $themeClass = (string) ($settings['theme_class'] ?? '');
        if (in_array($themeClass, ['tipi-section-muted', 'tipi-section-accent', 'tipi-content-narrow', 'tipi-no-gutters'], true)) {
            $classes[] = $themeClass;
        }
        foreach (is_array($settings['hidden'] ?? null) ? $settings['hidden'] : [] as $breakpoint) {
            if (in_array($breakpoint, ['xs', 'sm', 'md', 'lg', 'xl', 'xxl'], true)) {
                $classes[] = 'tipi-hide-' . $breakpoint;
            }
        }
        return $classes === [] ? '' : ' ' . implode(' ', $classes);
    }

    private static function safeCssUrl(string $url): bool
    {
        return !preg_match('/["\'()\\\\\r\n]/', html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private static function visibilityStyles(): string
    {
        return '<style>'
            . '.tipi-content-builder .tipi-image-size-small{max-width:480px}'
            . '.tipi-content-builder .tipi-image-size-medium{max-width:768px}'
            . '.tipi-content-builder .tipi-image-size-large{max-width:1200px}'
            . '@media(max-width:575px){.tipi-content-builder .tipi-hide-xs{display:none!important}}'
            . '@media(min-width:576px) and (max-width:767px){.tipi-content-builder .tipi-hide-sm{display:none!important}}'
            . '@media(min-width:768px) and (max-width:991px){.tipi-content-builder .tipi-hide-md{display:none!important}}'
            . '@media(min-width:992px) and (max-width:1199px){.tipi-content-builder .tipi-hide-lg{display:none!important}}'
            . '@media(min-width:1200px) and (max-width:1399px){.tipi-content-builder .tipi-hide-xl{display:none!important}}'
            . '@media(min-width:1400px){.tipi-content-builder .tipi-hide-xxl{display:none!important}}'
            . '</style>';
    }
}
