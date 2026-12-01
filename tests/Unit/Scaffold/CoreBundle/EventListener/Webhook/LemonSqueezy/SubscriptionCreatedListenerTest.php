<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\EventListener\Webhook\LemonSqueezy;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Scaffold\CoreBundle\Entity\Subscription;
use Scaffold\CoreBundle\Entity\Webhook;
use Scaffold\CoreBundle\Enum\WebhookStatus;
use Scaffold\CoreBundle\Enum\WorkspaceSubscriptionStatus;
use Scaffold\CoreBundle\Event\Webhook\SubscriptionCreatedEvent;
use Scaffold\CoreBundle\EventListener\Webhook\LemonSqueezy\SubscriptionCreatedListener;
use Scaffold\CoreBundle\Repository\SubscriptionRepository;
use Symfony\Component\Uid\UuidV7;

/**
 * @internal
 */
#[CoversClass(SubscriptionCreatedListener::class)]
final class SubscriptionCreatedListenerTest extends TestCase
{
    private MockObject&SubscriptionRepository $subscriptionRepository;
    private MockObject&EntityManagerInterface $entityManager;
    private MockObject&LoggerInterface $logger;
    private SubscriptionCreatedListener $listener;

    protected function setUp(): void
    {
        $this->subscriptionRepository = $this->createMock(SubscriptionRepository::class);
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->listener = new SubscriptionCreatedListener(
            $this->subscriptionRepository,
            $this->entityManager,
            $this->logger,
        );
    }

    public function testActivatesSubscriptionWithRenewsAt(): void
    {
        $subscriptionId = (new UuidV7())->toRfc4122();
        $subscription = new Subscription();
        $subscription->setProvider('lemon_squeezy');
        $subscription->setSubscriptionStatus(WorkspaceSubscriptionStatus::PENDING);

        $webhook = $this->makeWebhook($subscriptionId, [
            'id' => 'ls-sub-456',
            'attributes' => ['renews_at' => '2026-07-25T00:00:00.000000Z'],
        ]);

        $this->subscriptionRepository->method('find')->willReturn($subscription);
        $this->entityManager->expects(self::once())->method('flush');

        ($this->listener)(new SubscriptionCreatedEvent($webhook));

        self::assertSame(WorkspaceSubscriptionStatus::ACTIVE, $subscription->getSubscriptionStatus());
        self::assertSame('ls-sub-456', $subscription->getSubscriptionIdentifier());
        self::assertEquals(new DateTimeImmutable('2026-07-25T00:00:00.000000Z'), $subscription->getExpiresAt());
        self::assertSame(WebhookStatus::PROCESSED, $webhook->getStatus());
    }

    public function testActivatesSubscriptionSetsActivatedAt(): void
    {
        $subscriptionId = (new UuidV7())->toRfc4122();
        $subscription = new Subscription();
        $subscription->setProvider('lemon_squeezy');
        $subscription->setSubscriptionStatus(WorkspaceSubscriptionStatus::PENDING);

        $webhook = $this->makeWebhook($subscriptionId, [
            'id' => 'ls-sub-456',
            'attributes' => ['renews_at' => '2026-07-25T00:00:00.000000Z'],
        ]);

        $this->subscriptionRepository->method('find')->willReturn($subscription);

        ($this->listener)(new SubscriptionCreatedEvent($webhook));

        self::assertNotNull($subscription->getActivatedAt());
    }

    public function testDoesNotOverwriteExistingActivatedAt(): void
    {
        $subscriptionId = (new UuidV7())->toRfc4122();
        $subscription = new Subscription();
        $subscription->setProvider('lemon_squeezy');
        $subscription->setSubscriptionStatus(WorkspaceSubscriptionStatus::PENDING);
        $originalActivatedAt = new DateTimeImmutable('2026-01-01T00:00:00.000000Z');
        $subscription->setActivatedAt($originalActivatedAt);

        $webhook = $this->makeWebhook($subscriptionId, [
            'id' => 'ls-sub-456',
            'attributes' => ['renews_at' => '2026-07-25T00:00:00.000000Z'],
        ]);

        $this->subscriptionRepository->method('find')->willReturn($subscription);

        ($this->listener)(new SubscriptionCreatedEvent($webhook));

        self::assertEquals($originalActivatedAt, $subscription->getActivatedAt());
    }

    public function testActivatesSubscriptionWithoutRenewsAt(): void
    {
        $subscriptionId = (new UuidV7())->toRfc4122();
        $subscription = new Subscription();
        $subscription->setProvider('lemon_squeezy');
        $subscription->setSubscriptionStatus(WorkspaceSubscriptionStatus::PENDING);

        $webhook = $this->makeWebhook($subscriptionId, [
            'id' => 'ls-sub-789',
            'attributes' => [],
        ]);

        $this->subscriptionRepository->method('find')->willReturn($subscription);

        ($this->listener)(new SubscriptionCreatedEvent($webhook));

        self::assertSame(WorkspaceSubscriptionStatus::ACTIVE, $subscription->getSubscriptionStatus());
        self::assertSame('ls-sub-789', $subscription->getSubscriptionIdentifier());
        self::assertNull($subscription->getExpiresAt());
        self::assertSame(WebhookStatus::PROCESSED, $webhook->getStatus());
    }

    public function testFailsWhenNoSubscriptionId(): void
    {
        $webhook = new Webhook();
        $webhook->setProvider('lemon_squeezy');
        $webhook->setEvent('subscription_created');
        $webhook->setMeta(['custom_data' => []]);
        $webhook->setPayload([]);

        $this->subscriptionRepository->expects(self::never())->method('find');
        $this->logger->expects(self::once())->method('warning');

        ($this->listener)(new SubscriptionCreatedEvent($webhook));

        self::assertSame(WebhookStatus::FAILED, $webhook->getStatus());
    }

    public function testProcessedWhenSubscriptionNotFound(): void
    {
        $subscriptionId = (new UuidV7())->toRfc4122();
        $webhook = $this->makeWebhook($subscriptionId, []);

        $this->subscriptionRepository->method('find')->willReturn(null);
        $this->logger->expects(self::once())->method('warning');

        ($this->listener)(new SubscriptionCreatedEvent($webhook));

        self::assertSame(WebhookStatus::PROCESSED, $webhook->getStatus());
    }

    public function testSkipsNonLemonSqueezyWebhook(): void
    {
        $webhook = new Webhook();
        $webhook->setProvider('other_provider');
        $webhook->setEvent('subscription_created');
        $webhook->setMeta([]);
        $webhook->setPayload([]);

        $this->subscriptionRepository->expects(self::never())->method('find');
        $this->entityManager->expects(self::never())->method('flush');

        ($this->listener)(new SubscriptionCreatedEvent($webhook));
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function makeWebhook(string $subscriptionId, array $payload): Webhook
    {
        $webhook = new Webhook();
        $webhook->setProvider('lemon_squeezy');
        $webhook->setEvent('subscription_created');
        $webhook->setMeta([
            'event_name' => 'subscription_created',
            'custom_data' => ['subscription_id' => $subscriptionId],
        ]);
        $webhook->setPayload($payload);

        return $webhook;
    }
}
