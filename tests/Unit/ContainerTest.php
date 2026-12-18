<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tipi\Core\Container;
use Tipi\Core\CoreServices;

final class ContainerTest extends TestCase
{
    protected function tearDown(): void
    {
        Container::setInstance(null);
    }

    public function testSingletonReturnsSameInstance(): void
    {
        $container = new Container();
        $container->singleton('demo', static fn (): object => new \stdClass());

        $first = $container->get('demo');
        $second = $container->get('demo');

        $this->assertSame($first, $second);
    }

    public function testCoreServicesRegisterExpectedBindings(): void
    {
        $container = CoreServices::register(new Container());

        $this->assertTrue($container->has(CoreServices::SERVICE_DB));
        $this->assertTrue($container->has(CoreServices::SERVICE_CACHE));
        $this->assertTrue($container->has(CoreServices::SERVICE_SETTINGS));
        $this->assertTrue($container->has(CoreServices::SERVICE_MODULES));
        $this->assertSame('Db', $container->get(CoreServices::SERVICE_DB));
        $this->assertInstanceOf(\CacheInterface::class, $container->get(CoreServices::SERVICE_CACHE));
    }
}
