<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tipi\Media\ResponsiveImage;

final class ResponsiveImageTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/tipi-img-' . bin2hex(random_bytes(6));
        mkdir($this->root . '/media', 0775, true);
    }

    protected function tearDown(): void
    {
        foreach (['/media/_w/*', '/media/*.*'] as $pattern) {
            array_map('unlink', glob($this->root . $pattern) ?: []);
        }
        @rmdir($this->root . '/media/_w');
        rmdir($this->root . '/media');
        rmdir($this->root);
    }

    public function testBuildsSmallerVariantsWithoutUpscaling(): void
    {
        $this->image('foto duze.png', 1000);

        $srcset = (new ResponsiveImage($this->root))->srcset('/media/foto duze.png', 'image/webp');

        $this->assertSame(
            '/media/_w/foto%20duze-480.webp 480w, /media/_w/foto%20duze-800.webp 800w, /media/foto%20duze.png 1000w',
            $srcset
        );
        $variant = getimagesize($this->root . '/media/_w/foto duze-480.webp');
        $this->assertNotFalse($variant);
        $this->assertSame(480, $variant[0]);
    }

    public function testSkipsUnsupportedBrowserSmallAndForeignImages(): void
    {
        $this->image('male.png', 300);
        $this->image('duze.png', 1000);
        $images = new ResponsiveImage($this->root);

        $this->assertSame('', $images->srcset('/media/duze.png', 'text/html'));
        $this->assertSame('', $images->srcset('/media/male.png', 'image/webp'));
        $this->assertSame('', $images->srcset('/media/brak.png', 'image/webp'));
        $this->assertSame('', $images->srcset('/../' . basename($this->root) . '-obok/x.png', 'image/webp'));
    }

    private function image(string $name, int $width): void
    {
        if (!function_exists('imagewebp')) {
            $this->markTestSkipped('Brak GD z obsługą WebP.');
        }
        imagepng(imagecreatetruecolor($width, 100), $this->root . '/media/' . $name);
    }
}
