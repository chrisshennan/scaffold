<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\EventListener\Webhook;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Scaffold\CoreBundle\Entity\Webhook;
use Scaffold\CoreBundle\Event\Webhook\WebhookProcessedEvent;
use Scaffold\CoreBundle\EventListener\Webhook\WebhookQueuePingListener;
use Scaffold\CoreBundle\Service\Ping\PingManager;

/**
 * @internal
 */
#[CoversClass(WebhookQueuePingListener::class)]
final class WebhookQueuePingListenerTest extends TestCase
{
    private MockObject&PingManager $pingManager;

    protected function setUp(): void
    {
        $this->pingManager = $this->createMock(PingManager::class);
    }

    public function testDelegatesToPingManager(): void
    {
        $this->pingManager->expects(self::once())
            ->method('ping')
            ->with('webhook_queue_processing');

        ($this->makeListener())(new WebhookProcessedEvent(new Webhook()));
    }

    private function makeListener(): WebhookQueuePingListener
    {
        return new WebhookQueuePingListener($this->pingManager);
    }
}
