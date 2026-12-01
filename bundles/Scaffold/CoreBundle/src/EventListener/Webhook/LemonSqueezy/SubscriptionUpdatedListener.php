<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\EventListener\Webhook\LemonSqueezy;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Scaffold\CoreBundle\Enum\WebhookStatus;
use Scaffold\CoreBundle\Enum\WorkspaceSubscriptionStatus;
use Scaffold\CoreBundle\Event\Webhook\SubscriptionUpdatedEvent;
use Scaffold\CoreBundle\Repository\SubscriptionRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Uid\UuidV7;

#[AsEventListener(event: SubscriptionUpdatedEvent::class)]
final class SubscriptionUpdatedListener
{
    public function __construct(
        private readonly SubscriptionRepository $subscriptionRepository,
        private readonly EntityManagerInterface $entityManager,
        #[Autowire(service: 'monolog.logger.lemonsqueezy')]
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(SubscriptionUpdatedEvent $event): void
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

        $lemonSqueezyStatus = $payload['attributes']['status'] ?? null;

        if ($lemonSqueezyStatus === null) {
            $this->logger->warning('No status in subscription_updated payload', [
                'subscription_id' => $subscriptionId,
                'webhook_id' => $webhook->getId()->toRfc4122(),
            ]);

            $webhook->setStatus(WebhookStatus::FAILED);
            $this->entityManager->flush();

            return;
        }

        $mappedStatus = $this->mapStatus($lemonSqueezyStatus);

        if ($mappedStatus === null) {
            $this->logger->warning('Unknown LemonSqueezy subscription status', [
                'lemonsqueezy_subscription_status' => $lemonSqueezyStatus,
                'subscription_id' => $subscriptionId,
                'webhook_id' => $webhook->getId()->toRfc4122(),
            ]);

            $webhook->setStatus(WebhookStatus::FAILED);
            $this->entityManager->flush();

            return;
        }

        $subscription->setSubscriptionStatus($mappedStatus);

        if ($mappedStatus === WorkspaceSubscriptionStatus::CANCELLED) {
            $endsAt = $payload['attributes']['ends_at'] ?? null;
            if (is_string($endsAt)) {
                $subscription->setExpiresAt(new DateTimeImmutable($endsAt));
            }
        }

        if ($mappedStatus === WorkspaceSubscriptionStatus::ACTIVE) {
            $renewsAt = $payload['attributes']['renews_at'] ?? null;
            if (is_string($renewsAt)) {
                $subscription->setExpiresAt(new DateTimeImmutable($renewsAt));
            }
        }

        $webhook->setStatus(WebhookStatus::PROCESSED);
        $this->entityManager->flush();

        $this->logger->info('Subscription status updated', [
            'subscription_id' => $subscriptionId,
            'lemonsqueezy_subscription_status' => $lemonSqueezyStatus,
            'mapped_status' => $mappedStatus->value,
            'webhook_id' => $webhook->getId()->toRfc4122(),
        ]);
    }

    private function mapStatus(string $lemonSqueezyStatus): ?WorkspaceSubscriptionStatus
    {
        return match ($lemonSqueezyStatus) {
            'active' => WorkspaceSubscriptionStatus::ACTIVE,
            'cancelled' => WorkspaceSubscriptionStatus::CANCELLED,
            'expired' => WorkspaceSubscriptionStatus::EXPIRED,
            'past_due', 'paused', 'unpaid' => WorkspaceSubscriptionStatus::SUSPENDED,
            default => null,
        };
    }
}
