<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\MessageHandler;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Scaffold\CoreBundle\Entity\Webhook;
use Scaffold\CoreBundle\Enum\WebhookStatus;
use Scaffold\CoreBundle\Event\Webhook\SubscriptionCreatedEvent;
use Scaffold\CoreBundle\Event\Webhook\SubscriptionUpdatedEvent;
use Scaffold\CoreBundle\Event\Webhook\WebhookProcessedEvent;
use Scaffold\CoreBundle\Message\WebhookMessage;
use Scaffold\CoreBundle\MessageHandler\WebhookMessageHandler;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Uid\UuidV7;

/**
 * @internal
 */
#[CoversClass(WebhookMessageHandler::class)]
final class WebhookMessageHandlerTest extends TestCase
{
    private MockObject&EntityManagerInterface $entityManager;
    private MockObject&EventDispatcherInterface $eventDispatcher;
    private MockObject&LoggerInterface $logger;
    private WebhookMessageHandler $handler;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->eventDispatcher = $this->createMock(EventDispatcherInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->handler = new WebhookMessageHandler(
            $this->entityManager,
            $this->eventDispatcher,
            $this->logger,
        );
    }

    public function testLogsErrorWhenWebhookNotFound(): void
    {
        $id = new UuidV7();
        $this->entityManager->method('find')->willReturn(null);
        $this->logger->expects($this->once())->method('error')->with('Webhook not found', self::anything());
        $this->eventDispatcher->expects($this->never())->method('dispatch');

        ($this->handler)(new WebhookMessage($id));
    }

    #[DataProvider('subscriptionEventProvider')]
    public function testDispatchesSubscriptionEvent(string $webhookEvent, string $expectedEventClass): void
    {
        $webhook = $this->makeWebhook($webhookEvent);

        $this->entityManager->method('find')->willReturn($webhook);
        $this->entityManager->expects($this->once())->method('flush');

        $dispatched = [];
        $this->eventDispatcher->method('dispatch')
            ->willReturnCallback(static function (object $event) use (&$dispatched): object {
                $dispatched[] = $event;

                return $event;
            });

        ($this->handler)(new WebhookMessage($webhook->getId()));

        self::assertSame(WebhookStatus::DISPATCHED, $webhook->getStatus());
        self::assertCount(2, $dispatched);
        self::assertInstanceOf($expectedEventClass, $dispatched[0]);
        self::assertInstanceOf(WebhookProcessedEvent::class, $dispatched[1]);
    }

    /**
     * @return iterable<string, array{string, class-string}>
     */
    public static function subscriptionEventProvider(): iterable
    {
        yield 'subscription_created' => ['subscription_created', SubscriptionCreatedEvent::class];
        yield 'subscription_updated' => ['subscription_updated', SubscriptionUpdatedEvent::class];
    }

    public function testSkipsUnknownEvent(): void
    {
        $webhook = $this->makeWebhook('some_unknown_event');

        $this->entityManager->method('find')->willReturn($webhook);
        $this->entityManager->expects($this->once())->method('flush');
        $this->eventDispatcher->expects($this->once())->method('dispatch')
            ->with(self::isInstanceOf(WebhookProcessedEvent::class));
        $this->logger->expects($this->once())->method('info')->with('Skipping webhook event', self::anything());

        ($this->handler)(new WebhookMessage($webhook->getId()));

        self::assertSame(WebhookStatus::SKIPPED, $webhook->getStatus());
    }

    private function makeWebhook(string $event): Webhook
    {
        $webhook = new Webhook();
        $webhook->setProvider('lemon_squeezy');
        $webhook->setEvent($event);
        $webhook->setMeta([]);
        $webhook->setPayload([]);

        return $webhook;
    }
}
