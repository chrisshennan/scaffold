<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\EventListener\Webhook\TestMonitor;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Scaffold\CoreBundle\Entity\Subscription;
use Scaffold\CoreBundle\Entity\Webhook;
use Scaffold\CoreBundle\Enum\WebhookStatus;
use Scaffold\CoreBundle\Enum\WorkspaceSubscriptionStatus;
use Scaffold\CoreBundle\Event\Webhook\SubscriptionUpdatedEvent;
use Scaffold\CoreBundle\EventListener\Webhook\TestMonitor\SubscriptionUpdatedListener;
use Scaffold\CoreBundle\Repository\SubscriptionRepository;

/**
 * @internal
 */
#[CoversClass(SubscriptionUpdatedListener::class)]
final class SubscriptionUpdatedListenerTest extends TestCase
{
    private MockObject&SubscriptionRepository $subscriptionRepository;
    private MockObject&EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->subscriptionRepository = $this->createMock(SubscriptionRepository::class);
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
    }

    public function testSkipsNonTestMonitorWebhook(): void
    {
        $webhook = new Webhook();
        $webhook->setProvider('lemon_squeezy');
        $webhook->setEvent('subscription_updated');
        $webhook->setMeta([]);

        $this->subscriptionRepository->expects(self::never())->method('find');
        $this->entityManager->expects(self::never())->method('flush');

        ($this->makeListener())(new SubscriptionUpdatedEvent($webhook));
    }

    public function testFailsWhenMissingSubscriptionId(): void
    {
        $webhook = new Webhook();
        $webhook->setProvider('test-monitor');
        $webhook->setEvent('subscription_updated');
        $webhook->setMeta([]);

        $this->entityManager->expects(self::once())->method('flush');

        ($this->makeListener())(new SubscriptionUpdatedEvent($webhook));

        self::assertSame(WebhookStatus::FAILED, $webhook->getStatus());
    }

    public function testFailsWhenSubscriptionNotFound(): void
    {
        $subscription = new Subscription();
        $subscription->setProvider('test-monitor');
        $webhook = $this->makeWebhook($subscription);

        $this->subscriptionRepository->method('find')->willReturn(null);
        $this->entityManager->expects(self::once())->method('flush');

        ($this->makeListener())(new SubscriptionUpdatedEvent($webhook));

        self::assertSame(WebhookStatus::FAILED, $webhook->getStatus());
    }

    public function testActivatesSubscriptionAndSetsExpiry(): void
    {
        $subscription = new Subscription();
        $subscription->setProvider('test-monitor');
        $webhook = $this->makeWebhook($subscription);

        $this->subscriptionRepository->method('find')->willReturn($subscription);
        $this->entityManager->expects(self::once())->method('flush');

        ($this->makeListener())(new SubscriptionUpdatedEvent($webhook));

        self::assertSame(WorkspaceSubscriptionStatus::ACTIVE, $subscription->getSubscriptionStatus());
        self::assertSame(WebhookStatus::PROCESSED, $webhook->getStatus());
        self::assertEqualsWithDelta(
            (new DateTimeImmutable('+26 hours'))->getTimestamp(),
            $subscription->getExpiresAt()->getTimestamp(),
            5,
        );
    }

    private function makeListener(): SubscriptionUpdatedListener
    {
        return new SubscriptionUpdatedListener(
            $this->subscriptionRepository,
            $this->entityManager,
        );
    }

    private function makeWebhook(Subscription $subscription): Webhook
    {
        $webhook = new Webhook();
        $webhook->setProvider('test-monitor');
        $webhook->setEvent('subscription_updated');
        $webhook->setMeta(['subscription_id' => $subscription->getId()->toRfc4122()]);

        return $webhook;
    }
}
