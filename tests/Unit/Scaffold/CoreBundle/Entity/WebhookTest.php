<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\Entity;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Scaffold\CoreBundle\Entity\Webhook;
use Scaffold\CoreBundle\Enum\WebhookStatus;
use Symfony\Component\Uid\UuidV7;

/**
 * @internal
 */
#[CoversClass(Webhook::class)]
final class WebhookTest extends TestCase
{
    public function testIdIsAssignedOnConstruct(): void
    {
        $webhook = new Webhook();

        self::assertInstanceOf(UuidV7::class, $webhook->getId());
    }

    public function testDefaultStatusIsReceived(): void
    {
        $webhook = new Webhook();

        self::assertSame(WebhookStatus::RECEIVED, $webhook->getStatus());
    }

    public function testAccessors(): void
    {
        $webhook = new Webhook();

        self::assertSame($webhook, $webhook->setProvider('lemon_squeezy'));
        self::assertSame('lemon_squeezy', $webhook->getProvider());

        self::assertSame($webhook, $webhook->setEvent('subscription_created'));
        self::assertSame('subscription_created', $webhook->getEvent());

        $payload = ['id' => 123, 'attributes' => ['status' => 'active']];
        self::assertSame($webhook, $webhook->setPayload($payload));
        self::assertSame($payload, $webhook->getPayload());

        $meta = ['custom_data' => ['subscription_id' => 'abc-123']];
        self::assertSame($webhook, $webhook->setMeta($meta));
        self::assertSame($meta, $webhook->getMeta());

        self::assertSame($webhook, $webhook->setStatus(WebhookStatus::PROCESSED));
        self::assertSame(WebhookStatus::PROCESSED, $webhook->getStatus());
    }
}
