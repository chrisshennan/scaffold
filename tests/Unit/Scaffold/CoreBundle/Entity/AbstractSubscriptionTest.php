<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\Entity;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Scaffold\CoreBundle\Entity\AbstractSubscription;
use Scaffold\CoreBundle\Entity\Subscription;
use Scaffold\CoreBundle\Entity\Workspace;
use Scaffold\CoreBundle\Enum\WorkspaceSubscriptionStatus;

/**
 * @internal
 */
#[CoversClass(AbstractSubscription::class)]
#[CoversClass(Subscription::class)]
final class AbstractSubscriptionTest extends TestCase
{
    public function testDefaultSubscriptionStatusIsPending(): void
    {
        $subscription = new Subscription();
        $subscription->setProvider('lemon_squeezy');

        self::assertSame(WorkspaceSubscriptionStatus::PENDING, $subscription->getSubscriptionStatus());
    }

    public function testSetAndGetProvider(): void
    {
        $subscription = new Subscription();
        $subscription->setProvider('stripe');

        self::assertSame('stripe', $subscription->getProvider());
    }

    public function testSetAndGetSubscriptionStatus(): void
    {
        $subscription = new Subscription();
        $subscription->setProvider('lemon_squeezy');
        $subscription->setSubscriptionStatus(WorkspaceSubscriptionStatus::ACTIVE);

        self::assertSame(WorkspaceSubscriptionStatus::ACTIVE, $subscription->getSubscriptionStatus());
    }

    public function testMetadataIsEmptyArrayByDefault(): void
    {
        $subscription = new Subscription();

        self::assertSame([], $subscription->getMetadata());
    }

    public function testSetAndGetMetadata(): void
    {
        $subscription = new Subscription();
        $subscription->setMetadata(['workspace_id' => 'ws-uuid-123', 'extra' => 'value']);

        self::assertSame(['workspace_id' => 'ws-uuid-123', 'extra' => 'value'], $subscription->getMetadata());
    }

    public function testMetadataCanBeMergedWithoutOverwriting(): void
    {
        $subscription = new Subscription();
        $subscription->setMetadata(['key_a' => 'value_a']);
        $subscription->setMetadata(array_merge($subscription->getMetadata(), ['key_b' => 'value_b']));

        self::assertSame(['key_a' => 'value_a', 'key_b' => 'value_b'], $subscription->getMetadata());
    }

    public function testSubscriptionIdentifierIsNullByDefault(): void
    {
        $subscription = new Subscription();

        self::assertNull($subscription->getSubscriptionIdentifier());
    }

    public function testSetAndGetSubscriptionIdentifier(): void
    {
        $subscription = new Subscription();
        $subscription->setSubscriptionIdentifier('sub_abc123');

        self::assertSame('sub_abc123', $subscription->getSubscriptionIdentifier());
    }

    public function testSubscriptionIdentifierCanBeSetToNull(): void
    {
        $subscription = new Subscription();
        $subscription->setSubscriptionIdentifier('sub_abc123');
        $subscription->setSubscriptionIdentifier(null);

        self::assertNull($subscription->getSubscriptionIdentifier());
    }

    public function testSetAndGetWorkspace(): void
    {
        $subscription = new Subscription();
        $workspace = new Workspace();

        $subscription->setWorkspace($workspace);

        self::assertSame($workspace, $subscription->getWorkspace());
    }

    public function testTwoSubscriptionsHaveDifferentIds(): void
    {
        $a = new Subscription();
        $b = new Subscription();

        self::assertNotSame($a->getId()->toRfc4122(), $b->getId()->toRfc4122());
    }

    public function testExpiresAtIsNullByDefault(): void
    {
        $subscription = new Subscription();

        self::assertNull($subscription->getExpiresAt());
    }

    public function testSetAndGetExpiresAt(): void
    {
        $subscription = new Subscription();
        $expiresAt = new DateTimeImmutable('2026-12-31');

        $subscription->setExpiresAt($expiresAt);

        self::assertSame($expiresAt, $subscription->getExpiresAt());
    }

    public function testExpiresAtCanBeSetToNull(): void
    {
        $subscription = new Subscription();
        $subscription->setExpiresAt(new DateTimeImmutable('2026-12-31'));
        $subscription->setExpiresAt(null);

        self::assertNull($subscription->getExpiresAt());
    }
}
