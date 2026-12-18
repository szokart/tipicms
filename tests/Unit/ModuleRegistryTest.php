<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tipi\Module\ModuleRegistry;

final class ModuleRegistryTest extends TestCase
{
    public function testDiscoversJsonManifest(): void
    {
        $modulesPath = dirname(__DIR__, 2) . '/tipiadmin/tipi/local';
        $manifest = ModuleRegistry::get('newsletter', $modulesPath);

        $this->assertIsArray($manifest);
        $this->assertSame('newsletter', $manifest['name'] ?? null);
        $this->assertSame('json', $manifest['manifest_type'] ?? null);
    }
}
