<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class WebpVariantTest extends TestCase
{
    /** open_basedir + obsługa błędów TIPIcms: sprawdzenie adresu URL nie może zgłosić ostrzeżenia. */
    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    public function testUrlPathDoesNotLeaveOpenBasedir(): void
    {
        require_once dirname(__DIR__, 2) . '/sky/core/webp.php';
        $root = dirname(__DIR__, 2);
        $_SERVER['DOCUMENT_ROOT'] = $root;
        set_error_handler(static function (int $severity, string $message): bool {
            if (error_reporting() & $severity) {
                throw new \ErrorException($message, 0, $severity);
            }
            return false;
        });
        ini_set('open_basedir', $root . PATH_SEPARATOR . sys_get_temp_dir());

        try {
            $path = (new \webp())->getPath('/design/tipi/images/home_tipicms.png');
        } finally {
            restore_error_handler();
        }

        $this->assertFileExists($path);
    }

    /** Przeglądarka przyjmuje AVIF, którego nie ma - ma dostać istniejący WebP, nie oryginał. */
    public function testReadyWebpIsServedWhenAvifIsMissing(): void
    {
        require_once dirname(__DIR__, 2) . '/sky/core/webp.php';
        $name = 'tipi-webp-' . bin2hex(random_bytes(6));
        $base = sys_get_temp_dir() . '/' . $name;
        file_put_contents($base . '.png', 'nie-obraz');
        file_put_contents($base . '.webp', 'wariant');
        $previousRoot = $_SERVER['DOCUMENT_ROOT'] ?? null;
        $_SERVER['DOCUMENT_ROOT'] = sys_get_temp_dir();
        $previous = $_SERVER['HTTP_ACCEPT'] ?? null;
        $_SERVER['HTTP_ACCEPT'] = 'image/avif,image/webp,*/*';

        try {
            $this->assertSame('/' . $name . '.webp', (new \webp())->toModern('/' . $name . '.png'));
            $this->assertFileDoesNotExist($base . '.avif');
        } finally {
            if ($previous === null) {
                unset($_SERVER['HTTP_ACCEPT']);
            } else {
                $_SERVER['HTTP_ACCEPT'] = $previous;
            }
            if ($previousRoot === null) {
                unset($_SERVER['DOCUMENT_ROOT']);
            } else {
                $_SERVER['DOCUMENT_ROOT'] = $previousRoot;
            }
            unlink($base . '.png');
            unlink($base . '.webp');
        }
    }

    public function testReadyVariantNeverConvertsAndIgnoresForeignOrStaleFiles(): void
    {
        require_once dirname(__DIR__, 2) . '/sky/core/webp.php';
        $name = 'tipi-ready-' . bin2hex(random_bytes(6));
        $base = sys_get_temp_dir() . '/' . $name;
        file_put_contents($base . '.jpg', 'zdjecie');
        $server = $_SERVER;
        $_SERVER['DOCUMENT_ROOT'] = sys_get_temp_dir();
        $_SERVER['HTTP_ACCEPT'] = 'image/webp';
        $webp = new \webp();

        try {
            $this->assertSame('/' . $name . '.jpg', $webp->toReady('/' . $name . '.jpg'));
            $this->assertFileDoesNotExist($base . '.webp');

            file_put_contents($base . '.webp', 'wariant');
            $html = '<img alt="a" src="https://strona.test/' . $name . '.jpg?v=1">';
            $this->assertSame(
                '<img alt="a" src="https://strona.test/' . $name . '.webp?v=1">',
                $webp->toReadyString($html, ['strona.test'])
            );
            $this->assertSame($html, $webp->toReadyString($html, ['inna.test']));

            touch($base . '.webp', time() - 3600);
            clearstatcache();
            $this->assertSame('/' . $name . '.jpg', $webp->toReady('/' . $name . '.jpg'));
        } finally {
            $_SERVER = $server;
            array_map('unlink', glob($base . '.*') ?: []);
        }
    }
}
