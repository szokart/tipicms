<?php

declare(strict_types=1);

namespace Tests\Unit;

use FileCache;
use FullPageCache;
use ApcuCache;
use PHPUnit\Framework\TestCase;
use TaggedCache;
use Tipi\Cache\CachePrefix;

final class CacheTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/tipicms-cache-' . bin2hex(random_bytes(6));
    }

    protected function tearDown(): void
    {
        if (!is_dir($this->directory)) { return; }
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->directory, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($iterator as $item) { $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname()); }
        rmdir($this->directory);
    }

    public function testTaggedCacheInvalidatesOnlyMatchingItems(): void
    {
        $cache = new TaggedCache(new FileCache($this->directory, 'test'), 'test');
        self::assertTrue($cache->set('page.1', 'one', 0, ['pages', 'menu']));
        self::assertTrue($cache->set('post.1', 'post', 0, ['posts']));
        self::assertSame(1, $cache->flushTags(['pages']));
        self::assertFalse($cache->has('page.1'));
        self::assertSame('post', $cache->get('post.1'));
    }

    public function testRememberCallsProducerOnce(): void
    {
        $calls = 0;
        $cache = new TaggedCache(new FileCache($this->directory, 'test'), 'test');
        $producer = static function () use (&$calls): int { return ++$calls; };
        self::assertSame(1, $cache->remember('key', 60, $producer, ['config']));
        self::assertSame(1, $cache->remember('key', 60, $producer, ['config']));
        self::assertSame(1, $calls);
    }

    public function testApcuClearRemovesOnlyItsOwnPrefix(): void
    {
        if (!function_exists('apcu_store') || filter_var(ini_get('apc.enabled'), FILTER_VALIDATE_BOOL) === false) {
            self::markTestSkipped('APCu nie jest aktywne w PHP uruchamiajacym testy.');
        }

        $projectPrefix = 'tipicms-test-' . bin2hex(random_bytes(6));
        $otherPrefix = 'other-project-' . bin2hex(random_bytes(6));
        $projectCache = new ApcuCache($projectPrefix);
        $otherCache = new ApcuCache($otherPrefix);

        self::assertTrue($projectCache->set('own', 'value', 60));
        self::assertTrue($otherCache->set('other', 'value', 60));
        self::assertTrue($projectCache->clear());
        self::assertFalse($projectCache->has('own'));
        self::assertTrue($otherCache->has('other'));

        $otherCache->delete('other');
    }

    public function testAutomaticPrefixIsStableAndSeparatedBySite(): void
    {
        $first = CachePrefix::forSite('https://Klient.example.pl/', $this->directory);
        self::assertSame($first, CachePrefix::forSite('https://klient.example.pl', $this->directory));
        self::assertNotSame($first, CachePrefix::forSite('https://inny-klient.example.pl', $this->directory));
        self::assertSame('client:42', CachePrefix::normalizeOverride('client:42'));
        self::assertSame('', CachePrefix::normalizeOverride('nie poprawny prefiks'));
    }

    public function testFullPageCacheBypassesUnsafeRequestsAndAdmin(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REQUEST_URI'] = '/';
        self::assertTrue(FullPageCache::shouldBypass());
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/tipiadmin/posts';
        self::assertTrue(FullPageCache::shouldBypass());
        $_SERVER['REQUEST_URI'] = '/oferta';
        self::assertFalse(FullPageCache::shouldBypass());
        $_SERVER['REQUEST_URI'] = '/llms.txt';
        self::assertTrue(FullPageCache::shouldBypass());
        $_SERVER['REQUEST_URI'] = '/llms-full.txt';
        self::assertTrue(FullPageCache::shouldBypass());
    }
}
