<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Controller;

use Doctrine\ORM\EntityManagerInterface;
use JsonException;
use Psr\Log\LoggerInterface;
use Scaffold\CoreBundle\Entity\Webhook;
use Scaffold\CoreBundle\Enum\WebhookStatus;
use Scaffold\CoreBundle\Message\WebhookMessage;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;

class LemonSqueezyWebhookController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly MessageBusInterface $messageBus,
        #[Autowire(service: 'monolog.logger.lemonsqueezy')]
        private readonly LoggerInterface $logger,
        #[Autowire(env: 'LEMONSQUEEZY_SIGNING_SECRET')]
        private readonly string $signingSecret,
    ) {
    }

    #[Route('/webhook/lemonsqueezy', name: 'app_webhook_lemonsqueezy', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        if ($this->signingSecret === '') {
            $this->logger->error('LemonSqueezy webhook rejected: signing secret is not configured');

            return new JsonResponse(['error' => 'Webhook not configured'], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        $rawBody = $request->getContent();
        $signature = $request->headers->get('X-Signature');

        $expected = hash_hmac('sha256', $rawBody, $this->signingSecret);

        if ($signature === null || !hash_equals($expected, $signature)) {
            $this->logger->warning('LemonSqueezy webhook signature mismatch', [
                'received_signature' => $signature !== null ? substr($signature, 0, 12).'...' : 'missing',
            ]);

            return new JsonResponse(['error' => 'Invalid signature'], Response::HTTP_FORBIDDEN);
        }

        try {
            $data = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $this->logger->warning('LemonSqueezy webhook with valid signature had malformed JSON');

            return new JsonResponse(['error' => 'Malformed JSON'], Response::HTTP_BAD_REQUEST);
        }

        if (!is_array($data)) {
            return new JsonResponse(['error' => 'Malformed JSON'], Response::HTTP_BAD_REQUEST);
        }

        $eventName = $data['meta']['event_name'] ?? 'unknown';

        $webhook = new Webhook();
        $webhook->setProvider('lemon_squeezy');
        $webhook->setEvent($eventName);
        $webhook->setPayload($data['data'] ?? []);
        $webhook->setMeta($data['meta'] ?? []);
        $webhook->setStatus(WebhookStatus::RECEIVED);

        $this->entityManager->persist($webhook);
        $this->entityManager->flush();

        $this->logger->info('LemonSqueezy webhook received', [
            'event' => $eventName,
            'webhook_id' => $webhook->getId()->toRfc4122(),
        ]);

        try {
            $this->messageBus->dispatch(new WebhookMessage($webhook->getId()));
        } catch (Throwable $throwable) {
            $this->logger->error('Failed to process webhook', [
                'webhook_id' => $webhook->getId()->toRfc4122(),
                'error' => $throwable->getMessage(),
            ]);
        }

        return new JsonResponse(['received' => true], Response::HTTP_OK);
    }
}
