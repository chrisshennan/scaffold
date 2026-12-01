<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\MessageHandler;

use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Scaffold\CoreBundle\Entity\Webhook;
use Scaffold\CoreBundle\Enum\WebhookStatus;
use Scaffold\CoreBundle\Event\Webhook\SubscriptionCreatedEvent;
use Scaffold\CoreBundle\Event\Webhook\SubscriptionUpdatedEvent;
use Scaffold\CoreBundle\Event\Webhook\WebhookProcessedEvent;
use Scaffold\CoreBundle\Message\WebhookMessage;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class WebhookMessageHandler
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly EventDispatcherInterface $eventDispatcher,
        #[Autowire(service: 'monolog.logger.lemonsqueezy')]
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(WebhookMessage $message): void
    {
        $webhook = $this->entityManager->find(Webhook::class, $message->webhookId);

        if ($webhook === null) {
            $this->logger->error('Webhook not found', [
                'webhook_id' => $message->webhookId->toRfc4122(),
            ]);

            return;
        }

        match ($webhook->getEvent()) {
            'subscription_created' => $this->dispatchEvent($webhook, new SubscriptionCreatedEvent($webhook)),
            'subscription_updated' => $this->dispatchEvent($webhook, new SubscriptionUpdatedEvent($webhook)),
            default => $this->skipEvent($webhook),
        };

        // Always dispatch the WebhookProcessedEvent, even if the webhook was skipped or failed
        // So that any ping monitoring services know an item has been processed.
        $this->eventDispatcher->dispatch(new WebhookProcessedEvent($webhook));
    }

    private function dispatchEvent(Webhook $webhook, object $event): void
    {
        $webhook->setStatus(WebhookStatus::DISPATCHED);
        $this->entityManager->flush();

        $this->eventDispatcher->dispatch($event);
    }

    private function skipEvent(Webhook $webhook): void
    {
        $this->logger->info('Skipping webhook event', [
            'event' => $webhook->getEvent(),
            'webhook_id' => $webhook->getId()->toRfc4122(),
        ]);

        $webhook->setStatus(WebhookStatus::SKIPPED);
        $this->entityManager->flush();
    }
}
