<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\EventListener\Webhook\LemonSqueezy;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Scaffold\CoreBundle\Enum\WebhookStatus;
use Scaffold\CoreBundle\Enum\WorkspaceSubscriptionStatus;
use Scaffold\CoreBundle\Event\Webhook\SubscriptionCreatedEvent;
use Scaffold\CoreBundle\Repository\SubscriptionRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Uid\UuidV7;

#[AsEventListener(event: SubscriptionCreatedEvent::class)]
final class SubscriptionCreatedListener
{
    public function __construct(
        private readonly SubscriptionRepository $subscriptionRepository,
        private readonly EntityManagerInterface $entityManager,
        #[Autowire(service: 'monolog.logger.lemonsqueezy')]
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(SubscriptionCreatedEvent $event): void
    {
        $webhook = $event->getWebhook();

        if ($webhook->getProvider() !== 'lemon_squeezy') {
            return;
        }

        $meta = $webhook->getMeta();
        $payload = $webhook->getPayload();

        $subscriptionId = $meta['custom_data']['subscription_id'] ?? null;

        if ($subscriptionId === null) {
            $this->logger->warning('No subscription_id in webhook custom_data', [
                'webhook_id' => $webhook->getId()->toRfc4122(),
            ]);

            $webhook->setStatus(WebhookStatus::FAILED);
            $this->entityManager->flush();

            return;
        }

        $subscription = $this->subscriptionRepository->find(UuidV7::fromRfc4122($subscriptionId));

        if ($subscription === null) {
            $this->logger->warning('Subscription not found for webhook', [
                'subscription_id' => $subscriptionId,
                'webhook_id' => $webhook->getId()->toRfc4122(),
            ]);

            $webhook->setStatus(WebhookStatus::PROCESSED);
            $this->entityManager->flush();

            return;
        }

        $subscriptionIdentifier = $payload['id'] ?? null;
        $renewsAt = $payload['attributes']['renews_at'] ?? null;

        $subscription->setSubscriptionStatus(WorkspaceSubscriptionStatus::ACTIVE);

        if (is_string($subscriptionIdentifier)) {
            $subscription->setSubscriptionIdentifier($subscriptionIdentifier);
        }

        if (is_string($renewsAt)) {
            $subscription->setExpiresAt(new DateTimeImmutable($renewsAt));
        }

        $webhook->setStatus(WebhookStatus::PROCESSED);
        $this->entityManager->flush();

        $this->logger->info('Subscription activated', [
            'subscription_id' => $subscriptionId,
            'ls_subscription_id' => $subscriptionIdentifier,
            'webhook_id' => $webhook->getId()->toRfc4122(),
        ]);
    }
}
