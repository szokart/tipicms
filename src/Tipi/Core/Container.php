<?php

declare(strict_types=1);

namespace Tipi\Core;

use InvalidArgumentException;

/**
 * Minimalny kontener DI dla usług core TIPIcms 3.0+.
 */
final class Container
{
    private static ?self $instance = null;

    /** @var array<string, callable(self): mixed> */
    private array $factories = [];

    /** @var array<string, mixed> */
    private array $resolved = [];

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public static function setInstance(?self $container): void
    {
        self::$instance = $container;
    }

    public function singleton(string $id, callable $factory): void
    {
        $this->factories[$id] = static function (self $container) use ($factory, $id): mixed {
            if (!array_key_exists($id, $container->resolved)) {
                $container->resolved[$id] = $factory($container);
            }

            return $container->resolved[$id];
        };
    }

    public function bind(string $id, callable $factory): void
    {
        unset($this->resolved[$id]);
        $this->factories[$id] = $factory;
    }

    public function has(string $id): bool
    {
        return array_key_exists($id, $this->factories);
    }

    public function get(string $id): mixed
    {
        if (!array_key_exists($id, $this->factories)) {
            throw new InvalidArgumentException('Niezarejestrowana usługa kontenera: ' . $id);
        }

        return $this->factories[$id]($this);
    }

    /** @return array<string, mixed> */
    public function resolved(): array
    {
        return $this->resolved;
    }

    public function flush(): void
    {
        $this->factories = [];
        $this->resolved = [];
    }
}
