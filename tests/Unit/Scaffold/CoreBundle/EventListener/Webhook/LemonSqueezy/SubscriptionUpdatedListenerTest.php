<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\EventListener\Webhook\LemonSqueezy;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Scaffold\CoreBundle\Entity\Subscription;
use Scaffold\CoreBundle\Entity\Webhook;
use Scaffold\CoreBundle\Enum\WebhookStatus;
use Scaffold\CoreBundle\Enum\WorkspaceSubscriptionStatus;
use Scaffold\CoreBundle\Event\Webhook\SubscriptionUpdatedEvent;
use Scaffold\CoreBundle\EventListener\Webhook\LemonSqueezy\SubscriptionUpdatedListener;
use Scaffold\CoreBundle\Repository\SubscriptionRepository;
use Symfony\Component\Uid\UuidV7;

/**
 * @internal
 */
#[CoversClass(SubscriptionUpdatedListener::class)]
final class SubscriptionUpdatedListenerTest extends TestCase
{
    private MockObject&SubscriptionRepository $subscriptionRepository;
    private MockObject&EntityManagerInterface $entityManager;
    private MockObject&LoggerInterface $logger;
    private SubscriptionUpdatedListener $listener;

    protected function setUp(): void
    {
        $this->subscriptionRepository = $this->createMock(SubscriptionRepository::class);
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->listener = new SubscriptionUpdatedListener(
            $this->subscriptionRepository,
            $this->entityManager,
            $this->logger,
        );
    }

    public function testMapsActiveStatus(): void
    {
        $subscriptionId = (new UuidV7())->toRfc4122();
        $subscription = $this->makeSubscription();

        $webhook = $this->makeWebhook($subscriptionId, [
            'attributes' => [
                'status' => 'active',
                'renews_at' => '2026-07-25T00:00:00.000000Z',
            ],
        ]);

        $this->subscriptionRepository->method('find')->willReturn($subscription);

        ($this->listener)(new SubscriptionUpdatedEvent($webhook));

        self::assertSame(WorkspaceSubscriptionStatus::ACTIVE, $subscription->getSubscriptionStatus());
        self::assertEquals(new DateTimeImmutable('2026-07-25T00:00:00.000000Z'), $subscription->getExpiresAt());
        self::assertSame(WebhookStatus::PROCESSED, $webhook->getStatus());
    }

    public function testSetsActivatedAtOnFirstActivationWhenNull(): void
    {
        $subscriptionId = (new UuidV7())->toRfc4122();
        $subscription = $this->makeSubscription();
        self::assertNull($subscription->getActivatedAt());

        $webhook = $this->makeWebhook($subscriptionId, [
            'attributes' => [
                'status' => 'active',
                'renews_at' => '2026-07-25T00:00:00.000000Z',
            ],
        ]);

        $this->subscriptionRepository->method('find')->willReturn($subscription);

        ($this->listener)(new SubscriptionUpdatedEvent($webhook));

        self::assertNotNull($subscription->getActivatedAt());
    }

    public function testDoesNotOverwriteActivatedAtOnSubsequentActivation(): void
    {
        $subscriptionId = (new UuidV7())->toRfc4122();
        $subscription = $this->makeSubscription();
        $originalActivatedAt = new DateTimeImmutable('2026-01-01T00:00:00.000000Z');
        $subscription->setActivatedAt($originalActivatedAt);

        $webhook = $this->makeWebhook($subscriptionId, [
            'attributes' => [
                'status' => 'active',
                'renews_at' => '2026-07-25T00:00:00.000000Z',
            ],
        ]);

        $this->subscriptionRepository->method('find')->willReturn($subscription);

        ($this->listener)(new SubscriptionUpdatedEvent($webhook));

        self::assertEquals($originalActivatedAt, $subscription->getActivatedAt());
    }

    public function testMapsCancelledStatusWithEndsAt(): void
    {
        $subscriptionId = (new UuidV7())->toRfc4122();
        $subscription = $this->makeSubscription();

        $webhook = $this->makeWebhook($subscriptionId, [
            'attributes' => [
                'status' => 'cancelled',
                'ends_at' => '2026-08-01T00:00:00.000000Z',
            ],
        ]);

        $this->subscriptionRepository->method('find')->willReturn($subscription);

        ($this->listener)(new SubscriptionUpdatedEvent($webhook));

        self::assertSame(WorkspaceSubscriptionStatus::CANCELLED, $subscription->getSubscriptionStatus());
        self::assertEquals(new DateTimeImmutable('2026-08-01T00:00:00.000000Z'), $subscription->getExpiresAt());
        self::assertSame(WebhookStatus::PROCESSED, $webhook->getStatus());
    }

    public function testMapsExpiredStatus(): void
    {
        $subscriptionId = (new UuidV7())->toRfc4122();
        $subscription = $this->makeSubscription();

        $webhook = $this->makeWebhook($subscriptionId, [
            'attributes' => ['status' => 'expired'],
        ]);

        $this->subscriptionRepository->method('find')->willReturn($subscription);

        ($this->listener)(new SubscriptionUpdatedEvent($webhook));

        self::assertSame(WorkspaceSubscriptionStatus::EXPIRED, $subscription->getSubscriptionStatus());
        self::assertSame(WebhookStatus::PROCESSED, $webhook->getStatus());
    }

    #[DataProvider('suspendedStatusProvider')]
    public function testMapsSuspendedStatuses(string $lemonSqueezyStatus): void
    {
        $subscriptionId = (new UuidV7())->toRfc4122();
        $subscription = $this->makeSubscription();

        $webhook = $this->makeWebhook($subscriptionId, [
            'attributes' => ['status' => $lemonSqueezyStatus],
        ]);

        $this->subscriptionRepository->method('find')->willReturn($subscription);

        ($this->listener)(new SubscriptionUpdatedEvent($webhook));

        self::assertSame(WorkspaceSubscriptionStatus::SUSPENDED, $subscription->getSubscriptionStatus());
        self::assertSame(WebhookStatus::PROCESSED, $webhook->getStatus());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function suspendedStatusProvider(): iterable
    {
        yield 'past_due' => ['past_due'];
        yield 'paused' => ['paused'];
        yield 'unpaid' => ['unpaid'];
    }

    public function testFailsOnUnknownStatus(): void
    {
        $subscriptionId = (new UuidV7())->toRfc4122();
        $subscription = $this->makeSubscription();

        $webhook = $this->makeWebhook($subscriptionId, [
            'attributes' => ['status' => 'some_unknown_status'],
        ]);

        $this->subscriptionRepository->method('find')->willReturn($subscription);
        $this->logger->expects(self::once())->method('warning');

        ($this->listener)(new SubscriptionUpdatedEvent($webhook));

        self::assertSame(WebhookStatus::FAILED, $webhook->getStatus());
        self::assertSame(WorkspaceSubscriptionStatus::ACTIVE, $subscription->getSubscriptionStatus());
    }

    public function testFailsWhenNoSubscriptionId(): void
    {
        $webhook = new Webhook();
        $webhook->setProvider('lemon_squeezy');
        $webhook->setEvent('subscription_updated');
        $webhook->setMeta(['custom_data' => []]);
        $webhook->setPayload([]);

        $this->subscriptionRepository->expects(self::never())->method('find');
        $this->logger->expects(self::once())->method('warning');

        ($this->listener)(new SubscriptionUpdatedEvent($webhook));

        self::assertSame(WebhookStatus::FAILED, $webhook->getStatus());
    }

    public function testProcessedWhenSubscriptionNotFound(): void
    {
        $subscriptionId = (new UuidV7())->toRfc4122();
        $webhook = $this->makeWebhook($subscriptionId, []);

        $this->subscriptionRepository->method('find')->willReturn(null);
        $this->logger->expects(self::once())->method('warning');

        ($this->listener)(new SubscriptionUpdatedEvent($webhook));

        self::assertSame(WebhookStatus::PROCESSED, $webhook->getStatus());
    }

    public function testFailsWhenNoStatusInPayload(): void
    {
        $subscriptionId = (new UuidV7())->toRfc4122();
        $subscription = $this->makeSubscription();

        $webhook = $this->makeWebhook($subscriptionId, [
            'attributes' => [],
        ]);

        $this->subscriptionRepository->method('find')->willReturn($subscription);
        $this->logger->expects(self::once())->method('warning');

        ($this->listener)(new SubscriptionUpdatedEvent($webhook));

        self::assertSame(WebhookStatus::FAILED, $webhook->getStatus());
    }

    public function testSkipsNonLemonSqueezyWebhook(): void
    {
        $webhook = new Webhook();
        $webhook->setProvider('other_provider');
        $webhook->setEvent('subscription_updated');
        $webhook->setMeta([]);
        $webhook->setPayload([]);

        $this->subscriptionRepository->expects(self::never())->method('find');
        $this->entityManager->expects(self::never())->method('flush');

        ($this->listener)(new SubscriptionUpdatedEvent($webhook));
    }

    private function makeSubscription(): Subscription
    {
        $subscription = new Subscription();
        $subscription->setProvider('lemon_squeezy');
        $subscription->setSubscriptionStatus(WorkspaceSubscriptionStatus::ACTIVE);

        return $subscription;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function makeWebhook(string $subscriptionId, array $payload): Webhook
    {
        $webhook = new Webhook();
        $webhook->setProvider('lemon_squeezy');
        $webhook->setEvent('subscription_updated');
        $webhook->setMeta([
            'event_name' => 'subscription_updated',
            'custom_data' => ['subscription_id' => $subscriptionId],
        ]);
        $webhook->setPayload($payload);

        return $webhook;
    }
}
