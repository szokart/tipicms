<?php

declare(strict_types=1);

namespace Tipi\Core\ContentBuilder;

/**
 * Obliczenia kontrastu kolorów wg WCAG 2.x (wzorzec sRGB).
 */
final class ColorContrast
{
    public const DEFAULT_TEXT = '#15233a';

    public const AA_TEXT_RATIO = 4.5;

    /** @var array<string, string> */
    public const THEME_BACKGROUNDS = [
        'tipi-section-muted' => '#f6f8fa',
        'tipi-section-accent' => '#e6f1f9',
    ];

    public static function meetsAaText(string $foreground, string $background): bool
    {
        $ratio = self::contrastRatio($foreground, $background);

        return $ratio !== null && $ratio >= self::AA_TEXT_RATIO;
    }

    public static function contrastRatio(string $foreground, string $background): ?float
    {
        $foregroundLuminance = self::relativeLuminance($foreground);
        $backgroundLuminance = self::relativeLuminance($background);
        if ($foregroundLuminance === null || $backgroundLuminance === null) {
            return null;
        }

        $hi = max($foregroundLuminance, $backgroundLuminance);
        $lo = min($foregroundLuminance, $backgroundLuminance);

        return ($hi + 0.05) / ($lo + 0.05);
    }

    public static function normalizeHex(string $color): ?string
    {
        $color = trim($color);
        if (!preg_match('/^#([0-9a-fA-F]{6})$/', $color, $match)) {
            return null;
        }

        return '#' . strtolower($match[1]);
    }

    public static function relativeLuminance(string $color): ?float
    {
        $hex = self::normalizeHex($color);
        if ($hex === null) {
            return null;
        }

        $hex = substr($hex, 1);
        $channels = [
            hexdec(substr($hex, 0, 2)) / 255,
            hexdec(substr($hex, 2, 2)) / 255,
            hexdec(substr($hex, 4, 2)) / 255,
        ];

        $linear = array_map(static function (float $channel): float {
            return $channel <= 0.03928
                ? $channel / 12.92
                : (($channel + 0.055) / 1.055) ** 2.4;
        }, $channels);

        return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
    }
}
