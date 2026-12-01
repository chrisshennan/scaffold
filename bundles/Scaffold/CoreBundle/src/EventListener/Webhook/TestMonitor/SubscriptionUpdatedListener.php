<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\EventListener\Webhook\TestMonitor;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Scaffold\CoreBundle\Enum\WebhookStatus;
use Scaffold\CoreBundle\Enum\WorkspaceSubscriptionStatus;
use Scaffold\CoreBundle\Event\Webhook\SubscriptionUpdatedEvent;
use Scaffold\CoreBundle\Repository\SubscriptionRepository;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Uid\UuidV7;

/**
 * Handles subscription_updated webhooks from the test-monitor provider. The test-monitor
 * sends a webhook each time it successfully processes a queue item (via WebhookMonitorService).
 * This listener renews the corresponding monitoring subscription — marking it ACTIVE and
 * extending its expiry by 26 hours — so that a missing ping within that window indicates
 * the queue has stopped processing.
 */
#[AsEventListener(event: SubscriptionUpdatedEvent::class)]
final readonly class SubscriptionUpdatedListener
{
    public function __construct(
        private SubscriptionRepository $subscriptionRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function __invoke(SubscriptionUpdatedEvent $event): void
    {
        $webhook = $event->getWebhook();

        if ($webhook->getProvider() !== 'test-monitor') {
            return;
        }

        $meta = $webhook->getMeta();
        $subscriptionId = $meta['subscription_id'] ?? null;

        if ($subscriptionId === null) {
            $webhook->setStatus(WebhookStatus::FAILED);
            $this->entityManager->flush();

            return;
        }

        $subscription = $this->subscriptionRepository->find(UuidV7::fromRfc4122($subscriptionId));

        if ($subscription === null) {
            $webhook->setStatus(WebhookStatus::FAILED);
            $this->entityManager->flush();

            return;
        }

        $subscription->setSubscriptionStatus(WorkspaceSubscriptionStatus::ACTIVE);
        $subscription->setExpiresAt(new DateTimeImmutable('+26 hours'));
        $webhook->setStatus(WebhookStatus::PROCESSED);

        $this->entityManager->flush();
    }
}
