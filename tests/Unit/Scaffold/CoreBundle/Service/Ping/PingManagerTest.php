<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\Service\Ping;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Scaffold\CoreBundle\Service\Ping\PingManager;
use Scaffold\CoreBundle\Service\Ping\PingServiceFactory;
use Scaffold\CoreBundle\Service\Ping\PingServiceInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ContainerBagInterface;

/**
 * @internal
 */
#[CoversClass(PingManager::class)]
final class PingManagerTest extends TestCase
{
    private MockObject&PingServiceFactory $pingServiceFactory;
    private MockObject&ContainerBagInterface $params;
    private MockObject&LoggerInterface $logger;

    protected function setUp(): void
    {
        $this->pingServiceFactory = $this->createMock(PingServiceFactory::class);
        $this->params = $this->createMock(ContainerBagInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);
    }

    public function testPingsAllUrlsForChannel(): void
    {
        $this->params->method('get')->willReturn([
            'webhook_queue_processing' => [
                'https://hc-ping.com/abc-123',
                'https://push.statuscake.com/?PK=xxx',
            ],
        ]);

        $pingService = $this->createMock(PingServiceInterface::class);
        $pingService->expects(self::exactly(2))->method('ping');
        $this->pingServiceFactory->method('forUrl')->willReturn($pingService);

        $this->makeManager()->ping('webhook_queue_processing');
    }

    public function testLogsWarningWhenNoPingServiceSupportsUrl(): void
    {
        $this->params->method('get')->willReturn([
            'webhook_queue_processing' => ['https://unknown.example.com/ping'],
        ]);

        $this->pingServiceFactory->method('forUrl')->willReturn(null);
        $this->logger->expects(self::once())->method('warning')->with('No ping service found for URL', self::anything());

        $this->makeManager()->ping('webhook_queue_processing');
    }

    public function testNoPingWhenChannelNotConfigured(): void
    {
        $this->params->method('get')->willReturn([]);

        $this->pingServiceFactory->expects(self::never())->method('forUrl');

        $this->makeManager()->ping('webhook_queue_processing');
    }

    public function testNoPingWhenChannelIsEmpty(): void
    {
        $this->params->method('get')->willReturn([
            'webhook_queue_processing' => [],
        ]);

        $this->pingServiceFactory->expects(self::never())->method('forUrl');

        $this->makeManager()->ping('webhook_queue_processing');
    }

    private function makeManager(): PingManager
    {
        return new PingManager($this->pingServiceFactory, $this->params, $this->logger);
    }
}
