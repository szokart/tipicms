<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Tipi\Core\LegacyAutoloader;

final class LegacyAutoloaderTest extends TestCase
{
    protected function setUp(): void
    {
        if (!defined('ROOT_DIR')) {
            define('ROOT_DIR', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
        }
    }

    public function testPreferAdminPathsResolvesPanelIndexBeforeFrontend(): void
    {
        LegacyAutoloader::preferAdminPaths();

        $path = $this->resolveClassFile('Index');
        $normalized = str_replace('\\', '/', (string) $path);

        self::assertStringContainsString('/tipiadmin/sky/core/index.class.php', $normalized);
        self::assertStringNotContainsString('/sky/core/index.php', $normalized);
    }

    public function testPreferAdminPathsResolvesPanelFrameworkBeforeFrontend(): void
    {
        LegacyAutoloader::preferAdminPaths();

        $path = $this->resolveClassFile('Framework');
        $normalized = str_replace('\\', '/', (string) $path);

        self::assertStringContainsString('/tipiadmin/sky/core/framework.class.php', $normalized);
        self::assertStringNotContainsString('/sky/core/framework.php', $normalized);
    }

    private function resolveClassFile(string $className): ?string
    {
        $reflection = new ReflectionClass(LegacyAutoloader::class);
        $method = $reflection->getMethod('findClassFile');

        /** @var ?string $path */
        $path = $method->invoke(null, $className);

        return $path;
    }
}
