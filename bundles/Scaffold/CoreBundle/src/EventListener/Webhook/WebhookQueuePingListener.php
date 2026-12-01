<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\EventListener\Webhook;

use Scaffold\CoreBundle\Event\Webhook\WebhookProcessedEvent;
use Scaffold\CoreBundle\Service\Ping\PingManager;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: WebhookProcessedEvent::class)]
final readonly class WebhookQueuePingListener
{
    public function __construct(
        private PingManager $pingManager,
    ) {
    }

    public function __invoke(WebhookProcessedEvent $event): void
    {
        $this->pingManager->ping('webhook_queue_processing');
    }
}
