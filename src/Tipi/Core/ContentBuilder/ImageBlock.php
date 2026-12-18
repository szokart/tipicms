<?php

declare(strict_types=1);

namespace Tipi\Core\ContentBuilder;

final class ImageBlock implements BlockType
{
    private const SIZES = ['original', 'large', 'medium', 'small'];
    private const RATIOS = ['auto', '16:9', '4:3', '1:1'];
    private const FITS = ['contain', 'cover'];

    public function type(): string
    {
        return 'image';
    }

    public function normalize(array $block): array
    {
        $decorative = $this->boolValue($block['decorative'] ?? false);
        $alt = $decorative ? '' : $this->limit((string) ($block['alt'] ?? ''), 255);

        return [
            'type' => $this->type(),
            'src' => (string) ($block['src'] ?? ''),
            'alt' => $alt,
            'decorative' => $decorative,
            'caption' => $this->limit((string) ($block['caption'] ?? ''), 500),
            'link' => $this->limit((string) ($block['link'] ?? ''), 2048),
            'size' => $this->option((string) ($block['size'] ?? 'original'), self::SIZES, 'original'),
            'ratio' => $this->option((string) ($block['ratio'] ?? 'auto'), self::RATIOS, 'auto'),
            'fit' => $this->option((string) ($block['fit'] ?? 'cover'), self::FITS, 'cover'),
        ];
    }

    public function render(array $block, string $profile): string
    {
        $src = (string) ($block['src'] ?? '');
        if ($src === '' || !Sanitizer::isSafeUrl($src, true)) {
            return '';
        }

        $block = $this->normalize($block);
        $escapedSrc = htmlspecialchars($src, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $escapedAlt = htmlspecialchars($block['alt'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $imageClass = $profile === 'bootstrap_5' ? 'img-fluid' : 'img-responsive';
        $styles = [];
        if ($block['ratio'] !== 'auto') {
            $styles[] = 'height:100%';
            $styles[] = 'width:100%';
            $styles[] = 'object-fit:' . $block['fit'];
        }
        $imageStyle = $styles === [] ? '' : ' style="' . implode(';', $styles) . '"';
        $decorativeAttr = $block['decorative'] ? ' role="presentation"' : '';
        $image = '<img src="' . $escapedSrc . '"' . $this->responsiveAttributes($src) . ' alt="' . $escapedAlt . '"' . $decorativeAttr
            . ' class="' . $imageClass . '" loading="lazy"' . $imageStyle . '>';
        if ($block['link'] !== '' && Sanitizer::isSafeUrl($block['link'])) {
            $escapedLink = htmlspecialchars($block['link'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $image = '<a href="' . $escapedLink . '">' . $image . '</a>';
        }

        $figureStyles = [];
        if ($block['ratio'] !== 'auto') {
            $figureStyles[] = 'aspect-ratio:' . str_replace(':', '/', $block['ratio']);
            $figureStyles[] = 'overflow:hidden';
        }
        $styleAttribute = $figureStyles === [] ? '' : ' style="' . implode(';', $figureStyles) . '"';
        $ratioClass = str_replace([':', 'auto'], ['x', 'natural'], $block['ratio']);
        $html = '<figure class="tipi-builder-block tipi-builder-image tipi-image-size-'
            . $block['size'] . ' tipi-image-ratio-' . $ratioClass . '"' . $styleAttribute . '>' . $image;
        if ($block['caption'] !== '') {
            $html .= '<figcaption>' . htmlspecialchars($block['caption'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</figcaption>';
        }
        return $html . '</figure>';
    }

    /** srcset dla lokalnych zdjęć; brak wariantów lub błąd oznacza zwykłe src. */
    private function responsiveAttributes(string $src): string
    {
        if (!defined('ROOT_DIR')) {
            return '';
        }

        try {
            if (!class_exists(\Tipi\Media\ResponsiveImage::class)) {
                require_once dirname(__DIR__, 2) . '/Media/ResponsiveImage.php';
            }
            $srcset = (new \Tipi\Media\ResponsiveImage((string) ROOT_DIR))
                ->srcset($src, (string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        } catch (\Throwable $e) {
            error_log('ImageBlock: ' . $e->getMessage());
            return '';
        }

        // "sizes" nie większe niż oryginał, żeby małe zdjęcie nie zostało rozciągnięte.
        if (preg_match('/ (\d+)w$/', $srcset, $largest) !== 1) {
            return '';
        }
        $width = min((int) $largest[1], 1200);

        return ' srcset="' . htmlspecialchars($srcset, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"'
            . ' sizes="(min-width: ' . $width . 'px) ' . $width . 'px, 100vw"';
    }

    public function editorSchema(): array
    {
        return [
            'label' => 'Obraz',
            'fields' => [
                ['name' => 'src', 'type' => 'media', 'required' => true],
                ['name' => 'alt', 'type' => 'text', 'max_length' => 255],
                ['name' => 'decorative', 'type' => 'checkbox'],
                ['name' => 'caption', 'type' => 'text', 'max_length' => 500],
                ['name' => 'link', 'type' => 'url', 'max_length' => 2048],
                ['name' => 'size', 'type' => 'select', 'options' => self::SIZES],
                ['name' => 'ratio', 'type' => 'select', 'options' => self::RATIOS],
                ['name' => 'fit', 'type' => 'select', 'options' => self::FITS],
            ],
        ];
    }

    /** @param list<string> $allowed */
    private function option(string $value, array $allowed, string $fallback): string
    {
        return in_array($value, $allowed, true) ? $value : $fallback;
    }

    private function limit(string $value, int $length): string
    {
        return function_exists('mb_substr') ? mb_substr($value, 0, $length) : substr($value, 0, $length);
    }

    private function boolValue(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return (int) $value === 1;
        }
        if (is_string($value)) {
            return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'on'], true);
        }

        return false;
    }
}
