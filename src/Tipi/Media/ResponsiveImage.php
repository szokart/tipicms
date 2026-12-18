<?php

declare(strict_types=1);

namespace Tipi\Media;

/**
 * Warianty WebP w kilku szerokościach dla atrybutu srcset.
 *
 * Warianty leżą w podkatalogu `_w` obok oryginału, żeby nie pojawiały się
 * na listach galerii i biblioteki mediów. Gotowe pliki są używane także
 * wtedy, gdy serwer nie potrafi ich sam wygenerować.
 */
final class ResponsiveImage
{
    public const VARIANT_DIRECTORY = '_w';
    public const DEFAULT_WIDTHS = [480, 800, 1200];
    private const MAX_SOURCE_PIXELS = 12_000_000;

    private string $rootDir;

    public function __construct(string $rootDir)
    {
        $this->rootDir = rtrim($rootDir, '/\\');
    }

    /**
     * Lista kandydatów srcset. Pusta, gdy obraz nie jest lokalny, przeglądarka
     * nie obsługuje WebP albo nie ma ani jednego mniejszego wariantu.
     *
     * @param list<int> $widths
     */
    public function srcset(string $url, string $accept, array $widths = self::DEFAULT_WIDTHS): string
    {
        if (!str_contains($accept, 'image/webp')) {
            return '';
        }

        $source = $this->localPath($url);
        $size = $source !== null ? @getimagesize($source) : false;
        if ($source === null || $size === false) {
            return '';
        }

        $fullWidth = (int) $size[0];
        $parts = pathinfo($source);
        $filename = $parts['filename'];
        $directory = ($parts['dirname'] ?? '.') . '/' . self::VARIANT_DIRECTORY;
        $urlPath = (string) preg_replace('/[?#].*$/', '', $url);
        $slash = strrpos($urlPath, '/');
        $urlDirectory = $slash === false ? '' : substr($urlPath, 0, $slash + 1);

        $candidates = [];
        foreach ($widths as $width) {
            if ($width >= $fullWidth) {
                continue;
            }
            $name = $filename . '-' . $width . '.webp';
            if ($this->ensureVariant($source, $directory . '/' . $name, $width)) {
                $candidates[] = $this->escapeUrl($urlDirectory . self::VARIANT_DIRECTORY . '/' . $name)
                    . ' ' . $width . 'w';
            }
        }

        if ($candidates === []) {
            return '';
        }

        // Największy kandydat: pełny WebP obok oryginału, a bez niego sam oryginał.
        $full = ($parts['dirname'] ?? '.') . '/' . $filename . '.webp';
        $fullUrl = is_file($full) && filesize($full) > 0 ? $urlDirectory . $filename . '.webp' : $urlPath;
        $candidates[] = $this->escapeUrl($fullUrl) . ' ' . $fullWidth . 'w';

        return implode(', ', $candidates);
    }

    private function localPath(string $url): ?string
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        if (preg_match('/\.(jpe?g|png|webp)$/i', $path) !== 1) {
            return null;
        }

        $root = realpath($this->rootDir);
        $real = realpath($this->rootDir . '/' . ltrim(rawurldecode($path), '/'));
        if ($root === false || $real === false || !str_starts_with($real, $root . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $real;
    }

    private function ensureVariant(string $source, string $target, int $width): bool
    {
        $exists = is_file($target) && filesize($target) > 0;
        if ($exists && filemtime($target) >= filemtime($source)) {
            return true;
        }

        if (!function_exists('imagewebp') || !function_exists('imagecreatefromstring')) {
            return $exists;
        }

        $size = @getimagesize($source);
        if ($size === false || $size[0] * $size[1] > self::MAX_SOURCE_PIXELS) {
            return $exists;
        }

        $data = @file_get_contents($source);
        $image = $data !== false ? @imagecreatefromstring($data) : false;
        if ($image === false) {
            return $exists;
        }

        imagepalettetotruecolor($image);
        $scaled = imagescale($image, $width);
        $directory = dirname($target);
        if ($scaled === false || (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory))) {
            return $exists;
        }

        imagealphablending($scaled, false);
        imagesavealpha($scaled, true);

        // Zapis przez plik tymczasowy: równoległe żądanie nie zobaczy urwanego obrazu.
        $temporary = $target . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@imagewebp($scaled, $temporary, 82) && filesize($temporary) > 0 && @rename($temporary, $target)) {
            return true;
        }
        if (is_file($temporary)) {
            unlink($temporary);
        }

        return $exists;
    }

    /** Spacje i przecinki rozdzielają kandydatów srcset, więc muszą być zakodowane. */
    private function escapeUrl(string $url): string
    {
        return str_replace([' ', ','], ['%20', '%2C'], $url);
    }
}
