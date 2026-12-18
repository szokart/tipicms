<?php

declare(strict_types=1);

namespace Tipi\Core\ContentBuilder;

final class Document
{
    public const SCHEMA_VERSION = 1;
    private const BREAKPOINTS = ['xs', 'sm', 'md', 'lg', 'xl', 'xxl'];
    private const THEME_CLASSES = ['', 'tipi-section-muted', 'tipi-section-accent', 'tipi-content-narrow', 'tipi-no-gutters'];

    /** @return array{schema_version: int, rows: list<array<string, mixed>>} */
    public static function empty(): array
    {
        return [
            'schema_version' => self::SCHEMA_VERSION,
            'rows' => [],
        ];
    }

    /** @return array{schema_version: int, rows: list<array<string, mixed>>} */
    public static function fromJson(?string $json): array
    {
        if ($json === null || trim($json) === '') {
            return self::empty();
        }

        try {
            $decoded = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return self::empty();
        }

        return is_array($decoded) ? self::normalize($decoded) : self::empty();
    }

    /**
     * @param array<string, mixed> $document
     * @return array{schema_version: int, rows: list<array<string, mixed>>}
     */
    public static function normalize(array $document): array
    {
        $normalized = self::empty();
        $rows = $document['rows'] ?? [];
        if (!is_array($rows)) {
            return $normalized;
        }

        foreach (array_slice($rows, 0, 100) as $row) {
            if (!is_array($row)) {
                continue;
            }

            $columns = [];
            $sourceColumns = [];
            foreach (array_slice(is_array($row['columns'] ?? null) ? $row['columns'] : [], 0, 12) as $column) {
                if (!is_array($column)) {
                    continue;
                }

                $width = (int) ($column['width'] ?? 12);
                if ($width < 1 || $width > 12) {
                    $width = 12;
                }

                $blocks = [];
                foreach (array_slice(is_array($column['blocks'] ?? null) ? $column['blocks'] : [], 0, 100) as $block) {
                    if (!is_array($block)) {
                        continue;
                    }

                    $normalizedBlock = BlockRegistry::defaults()->normalize($block);
                    if ($normalizedBlock !== null) {
                        $blocks[] = $normalizedBlock;
                    }
                }

                $columns[] = [
                    'width' => $width,
                    'blocks' => $blocks,
                    'settings' => self::normalizeColumnSettings(is_array($column['settings'] ?? null) ? $column['settings'] : []),
                ];
                $sourceColumns[] = $column;
            }

            [$columns, $sourceColumns] = self::constrainRowBaseWidths($columns, $sourceColumns);
            self::applyResponsiveWidths($columns, $sourceColumns);

            if ($columns !== []) {
                $normalized['rows'][] = [
                    'columns' => $columns,
                    'settings' => self::normalizeRowSettings(is_array($row['settings'] ?? null) ? $row['settings'] : []),
                ];
            }
        }

        return $normalized;
    }

    /**
     * @param array<string, mixed> $document
     */
    public static function encode(array $document): string
    {
        return json_encode(self::normalize($document), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     */
    private static function normalizeRowSettings(array $settings): array
    {
        $container = in_array(($settings['container'] ?? ''), ['none', 'container', 'container-fluid'], true)
            ? (string) $settings['container'] : 'none';
        $spacing = in_array(($settings['spacing'] ?? ''), ['none', 'sm', 'md', 'lg'], true)
            ? (string) $settings['spacing'] : 'none';
        $align = in_array(($settings['align'] ?? ''), ['start', 'center', 'end', 'stretch'], true)
            ? (string) $settings['align'] : 'stretch';
        $anchor = strtolower(trim((string) ($settings['anchor'] ?? '')));
        $anchor = preg_replace('/[^a-z0-9_-]+/', '-', $anchor) ?? '';
        $background = trim((string) ($settings['background_color'] ?? ''));
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $background)) {
            $background = '';
        }
        $backgroundImage = self::limit((string) ($settings['background_image'] ?? ''), 2048);
        $backgroundSize = in_array(($settings['background_size'] ?? ''), ['auto', 'cover', 'contain'], true)
            ? (string) $settings['background_size'] : 'cover';
        $backgroundPosition = in_array(($settings['background_position'] ?? ''), ['center', 'top', 'bottom'], true)
            ? (string) $settings['background_position'] : 'center';
        $requestedThemeClass = (string) ($settings['theme_class'] ?? '');
        $themeClass = in_array($requestedThemeClass, self::THEME_CLASSES, true) ? $requestedThemeClass : '';

        return [
            'container' => $container,
            'spacing' => $spacing,
            'align' => $align,
            'anchor' => trim($anchor, '-'),
            'background_color' => $background,
            'background_image' => $backgroundImage,
            'background_size' => $backgroundSize,
            'background_position' => $backgroundPosition,
            'theme_class' => $themeClass,
            'hidden' => self::normalizeVisibility($settings['hidden'] ?? []),
        ];
    }

    /**
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     */
    private static function normalizeColumnSettings(array $settings): array
    {
        $verticalAlign = in_array(($settings['vertical_align'] ?? ''), ['auto', 'start', 'center', 'end', 'stretch'], true)
            ? (string) $settings['vertical_align'] : 'auto';
        $requestedThemeClass = (string) ($settings['theme_class'] ?? '');
        return [
            'vertical_align' => $verticalAlign,
            'mobile_order' => max(0, min(12, (int) ($settings['mobile_order'] ?? 0))),
            'theme_class' => in_array($requestedThemeClass, self::THEME_CLASSES, true) ? $requestedThemeClass : '',
            'hidden' => self::normalizeVisibility($settings['hidden'] ?? []),
        ];
    }

    /** @return list<string> */
    private static function normalizeVisibility(mixed $hidden): array
    {
        if (!is_array($hidden)) {
            return [];
        }
        return array_values(array_intersect(self::BREAKPOINTS, array_map('strval', $hidden)));
    }

    private static function limit(string $value, int $length): string
    {
        return function_exists('mb_substr') ? mb_substr($value, 0, $length) : substr($value, 0, $length);
    }

    /**
     * @param array<int, array<string, mixed>> $columns
     * @param array<int, array<string, mixed>> $sourceColumns
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, array<string, mixed>>}
     */
    private static function constrainRowBaseWidths(array $columns, array $sourceColumns): array
    {
        $resultColumns = [];
        $resultSources = [];
        $used = 0;

        foreach ($columns as $index => $column) {
            $width = (int) $column['width'];
            if ($width === 12) {
                $resultColumns[] = $column;
                $resultSources[] = $sourceColumns[$index];
                $used = 0;
                continue;
            }

            $remaining = 12 - $used;
            if ($remaining <= 0) {
                break;
            }

            if ($width > $remaining) {
                $column['width'] = $remaining;
                $width = $remaining;
            }

            $used += $width;
            $resultColumns[] = $column;
            $resultSources[] = $sourceColumns[$index];
        }

        return [$resultColumns, $resultSources];
    }

    /**
     * @param array<int, array<string, mixed>> $columns
     * @param array<int, array<string, mixed>> $sourceColumns
     */
    private static function applyResponsiveWidths(array &$columns, array $sourceColumns): void
    {
        foreach (self::BREAKPOINTS as $breakpoint) {
            $used = 0;
            foreach ($columns as $index => &$column) {
                $sourceWidths = is_array($sourceColumns[$index]['widths'] ?? null)
                    ? $sourceColumns[$index]['widths']
                    : [];

                if (!array_key_exists($breakpoint, $sourceWidths)) {
                    continue;
                }

                $width = (int) $sourceWidths[$breakpoint];
                if ($width < 1 || $width > 12) {
                    continue;
                }

                if ($width === 12) {
                    $column['widths'][$breakpoint] = 12;
                    $used = 0;
                    continue;
                }

                $remaining = 12 - $used;
                if ($remaining <= 0) {
                    continue;
                }

                if ($width > $remaining) {
                    $width = $remaining;
                }

                $column['widths'][$breakpoint] = $width;
                $used += $width;
            }
            unset($column);
        }
    }
}
