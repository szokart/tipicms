<?php

declare(strict_types=1);

namespace Tipi\Admin;

use Tipi\Core\ComposerBootstrap as CoreComposerBootstrap;

final class ComposerBootstrap
{
    public static function projectRootFromAdmin(string $adminDir): string
    {
        return CoreComposerBootstrap::projectRoot(dirname($adminDir));
    }

    public static function registerFromAdmin(string $adminDir): bool
    {
        return CoreComposerBootstrap::register(dirname($adminDir));
    }
}