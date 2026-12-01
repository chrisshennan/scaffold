<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\Service\Ping;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Scaffold\CoreBundle\Service\Ping\PingServiceFactory;
use Scaffold\CoreBundle\Service\Ping\PingServiceInterface;

/**
 * @internal
 */
#[CoversClass(PingServiceFactory::class)]
final class PingServiceFactoryTest extends TestCase
{
    public function testReturnsMatchingService(): void
    {
        $url = 'https://hc-ping.com/abc-123';

        $service = $this->createStub(PingServiceInterface::class);
        $service->method('supports')->willReturnCallback(static fn (string $u) => $u === $url);

        $factory = new PingServiceFactory([$service]);

        self::assertSame($service, $factory->forUrl($url));
    }

    public function testReturnsNullWhenNoServiceMatches(): void
    {
        $service = $this->createStub(PingServiceInterface::class);
        $service->method('supports')->willReturn(false);

        $factory = new PingServiceFactory([$service]);

        self::assertNull($factory->forUrl('https://unknown.example.com/ping'));
    }

    public function testReturnsFirstMatchingService(): void
    {
        $url = 'https://hc-ping.com/abc-123';

        $first = $this->createStub(PingServiceInterface::class);
        $first->method('supports')->willReturn(true);

        $second = $this->createStub(PingServiceInterface::class);
        $second->method('supports')->willReturn(true);

        $factory = new PingServiceFactory([$first, $second]);

        self::assertSame($first, $factory->forUrl($url));
    }

    public function testReturnsNullWhenNoServicesRegistered(): void
    {
        $factory = new PingServiceFactory([]);

        self::assertNull($factory->forUrl('https://hc-ping.com/abc-123'));
    }
}
