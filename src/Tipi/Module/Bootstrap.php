<?php

declare(strict_types=1);

namespace Tipi\Module;

final class Bootstrap
{
    /** @return array<string, array<string, mixed>> */
    public static function modules(?string $modulesPath = null): array
    {
        return ModuleRegistry::discover($modulesPath);
    }

    /** @return array<string, mixed>|null */
    public static function module(string $name, ?string $modulesPath = null): ?array
    {
        return ModuleRegistry::get($name, $modulesPath);
    }

    public static function refresh(): void
    {
        ModuleRegistry::flushCache();
    }
}
