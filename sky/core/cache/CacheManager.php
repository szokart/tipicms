<?php

require_once dirname(__DIR__, 3) . '/src/Tipi/Cache/CachePrefix.php';

class CacheManager
{
    private static ?self $instance = null;
    private ?CacheInterface $driver = null;
    private ?string $activeDriver = null;
    private ?TaggedCache $taggedCache = null;
    private ?BlockCache $blockCache = null;
    private ?ConfigCache $configCache = null;

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public static function driver(): CacheInterface
    {
        return self::instance()->getDriver();
    }

    public static function tagged(): TaggedCache
    {
        return self::instance()->getTaggedCache();
    }

    public static function block(): BlockCache
    {
        return self::instance()->getBlockCache();
    }

    public static function config(): ConfigCache
    {
        return self::instance()->getConfigCache();
    }

    /** @param list<string> $tags */
    public static function remember(string $key, int $ttl, callable $producer, array $tags = []): mixed
    {
        return self::tagged()->remember($key, $ttl, $producer, $tags);
    }

    /** @param list<string> $tags */
    public static function flushTags(array $tags): int
    {
        return self::tagged()->flushTags($tags);
    }

    /** @return array{driver: string, configured_driver: string, driver_cleared: bool, runtime_cleared: list<string>} */
    public static function clearAll(): array
    {
        $manager = self::instance();
        $driver = $manager->getDriver();
        $driverName = $manager->resolveActiveDriverName($driver);
        $driverCleared = $driver->clear();
        $runtimeCleared = $manager->clearRuntimeCaches();

        return [
            'driver' => $driverName,
            'configured_driver' => $manager->getDriverName(),
            'driver_cleared' => $driverCleared,
            'runtime_cleared' => $runtimeCleared,
        ];
    }

    /** @return array<string, mixed> */
    public static function status(): array
    {
        $manager = self::instance();
        $configuredDriver = $manager->getDriverName();
        $driver = $manager->getDriver();
        $activeDriver = $manager->resolveActiveDriverName($driver);

        return [
            'configured_driver' => $configuredDriver,
            'active_driver' => $activeDriver,
            'cache_prefix' => $manager->getCachePrefix(),
            'driver_class' => get_class($driver),
            'uses_fallback' => $configuredDriver !== $activeDriver,
            'clear_scope' => [
                'storage' => [
                    'file' => $activeDriver === 'file',
                    'apcu' => $activeDriver === 'apcu',
                    'redis' => $activeDriver === 'redis',
                ],
                'runtime_available' => $manager->getRuntimeCacheTargets(),
            ],
        ];
    }

    private function getDriver(): CacheInterface
    {
        if ($this->driver !== null) {
            return $this->driver;
        }

        $driverName = $this->getDriverName();
        if ($driverName === 'redis') {
            $redisCache = $this->createRedisDriver();
            if ($redisCache !== null) {
                $this->driver = $redisCache;
                $this->activeDriver = 'redis';
                return $this->driver;
            }
        }

        if ($driverName === 'apcu') {
            $apcuCache = new ApcuCache($this->getCachePrefix());
            if ($apcuCache->has('__tipicms_probe__') || $apcuCache->set('__tipicms_probe__', 1, 5)) {
                $apcuCache->delete('__tipicms_probe__');
                $this->driver = $apcuCache;
                $this->activeDriver = 'apcu';
                return $this->driver;
            }
        }

        $this->driver = new FileCache($this->getFileCacheRoot(), $this->getCachePrefix());
        $this->activeDriver = 'file';

        return $this->driver;
    }

    private function getTaggedCache(): TaggedCache
    {
        if ($this->taggedCache === null) {
            $this->taggedCache = new TaggedCache($this->getDriver(), 'tipicms');
        }

        return $this->taggedCache;
    }

    private function getBlockCache(): BlockCache
    {
        if ($this->blockCache === null) {
            $this->blockCache = new BlockCache($this->getTaggedCache());
        }

        return $this->blockCache;
    }

    private function getConfigCache(): ConfigCache
    {
        if ($this->configCache === null) {
            $this->configCache = new ConfigCache($this->getTaggedCache());
        }

        return $this->configCache;
    }

    private function getDriverName(): string
    {
        $driver = defined('TIPI_CACHE_DRIVER') ? (string) TIPI_CACHE_DRIVER : '';
        if ($driver === '' && isset($_SERVER['TIPI_CACHE_DRIVER'])) {
            $driver = (string) $_SERVER['TIPI_CACHE_DRIVER'];
        }
        if ($driver === '') {
            $envDriver = getenv('TIPI_CACHE_DRIVER');
            $driver = $envDriver !== false ? (string) $envDriver : '';
        }
        if ($driver === '') {
            $iniDriver = get_cfg_var('tipi.cache_driver');
            $driver = is_string($iniDriver) ? $iniDriver : '';
        }

        $normalized = strtolower(trim($driver));
        return in_array($normalized, ['apcu', 'file', 'redis'], true) ? $normalized : 'file';
    }

    private function getCachePrefix(): string
    {
        $prefix = defined('TIPI_CACHE_PREFIX') ? (string) TIPI_CACHE_PREFIX : '';
        // Wersje przed 3.2.2 ustawiały ten wspólny prefiks w lokalnym sky/sky.php.
        // Traktujemy go jako wartość domyślną, aby aktualizacja izolowała istniejące strony.
        if ($prefix === 'tipicmspl') {
            $prefix = '';
        }
        if ($prefix === '' && isset($_SERVER['TIPI_CACHE_PREFIX'])) {
            $prefix = (string) $_SERVER['TIPI_CACHE_PREFIX'];
        }
        if ($prefix === '') {
            $envPrefix = getenv('TIPI_CACHE_PREFIX');
            $prefix = $envPrefix !== false ? (string) $envPrefix : '';
        }
        if ($prefix === '') {
            $iniPrefix = get_cfg_var('tipi.cache_prefix');
            $prefix = is_string($iniPrefix) ? $iniPrefix : '';
        }

        $prefix = \Tipi\Cache\CachePrefix::normalizeOverride($prefix);
        if ($prefix !== '') {
            return $prefix;
        }

        $rootDir = defined('ROOT_DIR')
            ? rtrim((string) ROOT_DIR, '\\/')
            : dirname(__DIR__, 3);
        $siteConfigPath = $rootDir . DIRECTORY_SEPARATOR . 'sky' . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'xml' . DIRECTORY_SEPARATOR . 'site.xml';
        $baseUrl = '';

        if (is_file($siteConfigPath)) {
            $siteConfig = @simplexml_load_file($siteConfigPath);
            if ($siteConfig !== false) {
                $prefix = \Tipi\Cache\CachePrefix::normalizeOverride((string) ($siteConfig->cache_prefix ?? ''));
                if ($prefix !== '') {
                    return $prefix;
                }
                $baseUrl = (string) ($siteConfig->base_url ?? '');
            }
        }

        return \Tipi\Cache\CachePrefix::forSite($baseUrl, $rootDir);
    }

    private function createRedisDriver(): ?CacheInterface
    {
        if (!class_exists('Redis') || !class_exists('RedisCache')) {
            return null;
        }

        try {
            $redis = new Redis();
            $host = getenv('TIPI_REDIS_HOST') ?: '127.0.0.1';
            $port = (int) (getenv('TIPI_REDIS_PORT') ?: 6379);
            $timeout = (float) (getenv('TIPI_REDIS_TIMEOUT') ?: 1.5);

            if (!$redis->connect((string) $host, $port, $timeout)) {
                return null;
            }

            $password = getenv('TIPI_REDIS_PASSWORD');
            if ($password !== false && $password !== '') {
                $redis->auth((string) $password);
            }

            $database = getenv('TIPI_REDIS_DATABASE');
            if ($database !== false && $database !== '') {
                $redis->select((int) $database);
            }

            $prefix = getenv('TIPI_REDIS_PREFIX') ?: $this->getCachePrefix();

            return new RedisCache($redis, (string) $prefix);
        } catch (Throwable $e) {
            return null;
        }
    }

    private function getFileCacheRoot(): string
    {
        $rootDir = defined('ROOT_DIR')
            ? rtrim((string) ROOT_DIR, '\\/')
            : dirname(__DIR__, 3);

        return $rootDir . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'tipi-cache';
    }

    private function resolveActiveDriverName(CacheInterface $driver): string
    {
        if ($this->activeDriver !== null) {
            return $this->activeDriver;
        }

        $className = strtolower(get_class($driver));
        if (str_contains($className, 'redis')) {
            $this->activeDriver = 'redis';
            return $this->activeDriver;
        }

        if (str_contains($className, 'apcu')) {
            $this->activeDriver = 'apcu';
            return $this->activeDriver;
        }

        $this->activeDriver = 'file';
        return $this->activeDriver;
    }

    /** @return list<string> */
    private function getRuntimeCacheTargets(): array
    {
        $targets = [];

        if ($this->hasRuntimeMethod('Db', 'clearCache')) {
            $targets[] = 'Db';
        }

        if ($this->hasRuntimeMethod('SiteIndex', 'clearCache')) {
            $targets[] = 'SiteIndex';
        }

        if ($this->hasRuntimeMethod('Wind', 'clearConfigCache')) {
            $targets[] = 'Wind.config';
        }

        if ($this->hasRuntimeMethod('Wind', 'clearMediaCache')) {
            $targets[] = 'Wind.media';
        }

        if ($this->hasRuntimeMethod('Tipi', 'clearControllerCache')) {
            $targets[] = 'Tipi.controllers';
        }

        if ($this->hasRuntimeMethod('Keyform', 'clearKeyCache')) {
            $targets[] = 'Keyform';
        }

        return $targets;
    }

    /** @return list<string> */
    private function clearRuntimeCaches(): array
    {
        $cleared = [];

        if ($this->hasRuntimeMethod('Db', 'clearCache')) {
            Db::clearCache();
            $cleared[] = 'Db';
        }

        if ($this->hasRuntimeMethod('SiteIndex', 'clearCache')) {
            SiteIndex::clearCache();
            $cleared[] = 'SiteIndex';
        }

        if ($this->hasRuntimeMethod('Wind', 'clearConfigCache')) {
            Wind::clearConfigCache();
            $cleared[] = 'Wind.config';
        }

        if ($this->hasRuntimeMethod('Wind', 'clearMediaCache')) {
            Wind::clearMediaCache();
            $cleared[] = 'Wind.media';
        }

        if ($this->hasRuntimeMethod('Tipi', 'clearControllerCache')) {
            Tipi::clearControllerCache();
            $cleared[] = 'Tipi.controllers';
        }

        if ($this->hasRuntimeMethod('Keyform', 'clearKeyCache')) {
            Keyform::clearKeyCache();
            $cleared[] = 'Keyform';
        }

        return $cleared;
    }

    private function hasRuntimeMethod(string $className, string $methodName): bool
    {
        if (!class_exists($className, false)) {
            return false;
        }

        return method_exists($className, $methodName);
    }
}
