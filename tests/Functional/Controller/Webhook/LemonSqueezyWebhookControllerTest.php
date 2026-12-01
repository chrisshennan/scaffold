<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller\Webhook;

use App\Entity\Workspace;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use Scaffold\CoreBundle\Controller\LemonSqueezyWebhookController;
use Scaffold\CoreBundle\Entity\Subscription;
use Scaffold\CoreBundle\Entity\Webhook;
use Scaffold\CoreBundle\Enum\WebhookStatus;
use Scaffold\CoreBundle\Enum\WorkspaceSubscriptionStatus;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * @internal
 */
#[CoversClass(LemonSqueezyWebhookController::class)]
final class LemonSqueezyWebhookControllerTest extends WebTestCase
{
    private const string SIGNING_SECRET = 'test-signing-secret';

    public function testValidSubscriptionCreatedWebhookActivatesSubscription(): void
    {
        $client = self::createClient();

        ['subscription' => $subscription] = $this->createWorkspaceWithPendingSubscription();

        $payload = $this->buildSubscriptionCreatedPayload($subscription->getId()->toRfc4122());

        $client->request('POST', '/webhook/lemonsqueezy', [], [], [
            'HTTP_X_Signature' => $this->signPayload($payload),
            'CONTENT_TYPE' => 'application/json',
        ], $payload);

        self::assertResponseStatusCodeSame(200);

        $entityManager = $this->getEntityManager();
        $entityManager->clear();

        $updatedSubscription = $entityManager->getRepository(Subscription::class)->find($subscription->getId());
        self::assertNotNull($updatedSubscription);
        self::assertSame(WorkspaceSubscriptionStatus::ACTIVE, $updatedSubscription->getSubscriptionStatus());
        self::assertSame('ls-sub-123', $updatedSubscription->getSubscriptionIdentifier());
        self::assertNotNull($updatedSubscription->getExpiresAt());

        $webhooks = $entityManager->getRepository(Webhook::class)->findBy(['event' => 'subscription_created']);
        self::assertCount(1, $webhooks);
        self::assertSame(WebhookStatus::PROCESSED, $webhooks[0]->getStatus());
    }

    public function testOrderCreatedWebhookIsSkipped(): void
    {
        $client = self::createClient();

        ['subscription' => $subscription] = $this->createWorkspaceWithPendingSubscription();

        $payload = $this->buildOrderCreatedPayload($subscription->getId()->toRfc4122());

        $client->request('POST', '/webhook/lemonsqueezy', [], [], [
            'HTTP_X_Signature' => $this->signPayload($payload),
            'CONTENT_TYPE' => 'application/json',
        ], $payload);

        self::assertResponseStatusCodeSame(200);

        $entityManager = $this->getEntityManager();
        $entityManager->clear();

        $updatedSubscription = $entityManager->getRepository(Subscription::class)->find($subscription->getId());
        self::assertSame(WorkspaceSubscriptionStatus::PENDING, $updatedSubscription->getSubscriptionStatus());

        $webhooks = $entityManager->getRepository(Webhook::class)->findBy(['event' => 'order_created']);
        self::assertCount(1, $webhooks);
        self::assertSame(WebhookStatus::SKIPPED, $webhooks[0]->getStatus());
    }

    public function testInvalidSignatureReturns403(): void
    {
        $client = self::createClient();

        ['subscription' => $subscription] = $this->createWorkspaceWithPendingSubscription();

        $payload = $this->buildOrderCreatedPayload($subscription->getId()->toRfc4122());

        $client->request('POST', '/webhook/lemonsqueezy', [], [], [
            'HTTP_X_Signature' => 'invalid-signature',
            'CONTENT_TYPE' => 'application/json',
        ], $payload);

        self::assertResponseStatusCodeSame(403);

        $entityManager = $this->getEntityManager();
        $entityManager->clear();

        $updatedSubscription = $entityManager->getRepository(Subscription::class)->find($subscription->getId());
        self::assertSame(WorkspaceSubscriptionStatus::PENDING, $updatedSubscription->getSubscriptionStatus());

        self::assertCount(0, $entityManager->getRepository(Webhook::class)->findAll());
    }

    public function testMalformedJsonWithValidSignatureReturns400(): void
    {
        $client = self::createClient();

        $payload = '{not json';

        $client->request('POST', '/webhook/lemonsqueezy', [], [], [
            'HTTP_X_Signature' => $this->signPayload($payload),
            'CONTENT_TYPE' => 'application/json',
        ], $payload);

        self::assertResponseStatusCodeSame(400);
        self::assertCount(0, $this->getEntityManager()->getRepository(Webhook::class)->findAll());
    }

    public function testMissingSignatureReturns403(): void
    {
        $client = self::createClient();

        $payload = $this->buildOrderCreatedPayload('00000000-0000-0000-0000-000000000000');

        $client->request('POST', '/webhook/lemonsqueezy', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], $payload);

        self::assertResponseStatusCodeSame(403);
        self::assertCount(0, $this->getEntityManager()->getRepository(Webhook::class)->findAll());
    }

    public function testUnknownSubscriptionIdReturns200(): void
    {
        $client = self::createClient();

        $unknownId = '01968888-0000-7000-8000-000000000000';
        $payload = $this->buildSubscriptionCreatedPayload($unknownId);

        $client->request('POST', '/webhook/lemonsqueezy', [], [], [
            'HTTP_X_Signature' => $this->signPayload($payload),
            'CONTENT_TYPE' => 'application/json',
        ], $payload);

        self::assertResponseStatusCodeSame(200);

        $entityManager = $this->getEntityManager();
        $entityManager->clear();

        $webhooks = $entityManager->getRepository(Webhook::class)->findBy(['event' => 'subscription_created']);
        self::assertCount(1, $webhooks);
        self::assertSame(WebhookStatus::PROCESSED, $webhooks[0]->getStatus());
    }

    public function testUnhandledEventIsSkipped(): void
    {
        $client = self::createClient();

        $payload = json_encode([
            'meta' => [
                'event_name' => 'order_refunded',
                'custom_data' => [],
            ],
            'data' => [
                'id' => '1',
                'type' => 'orders',
                'attributes' => [],
            ],
        ], JSON_THROW_ON_ERROR);

        $client->request('POST', '/webhook/lemonsqueezy', [], [], [
            'HTTP_X_Signature' => $this->signPayload($payload),
            'CONTENT_TYPE' => 'application/json',
        ], $payload);

        self::assertResponseStatusCodeSame(200);

        $entityManager = $this->getEntityManager();
        $entityManager->clear();

        $webhooks = $entityManager->getRepository(Webhook::class)->findBy(['event' => 'order_refunded']);
        self::assertCount(1, $webhooks);
        self::assertSame(WebhookStatus::SKIPPED, $webhooks[0]->getStatus());
    }

    private function signPayload(string $payload): string
    {
        return hash_hmac('sha256', $payload, self::SIGNING_SECRET);
    }

    private function buildSubscriptionCreatedPayload(string $subscriptionId): string
    {
        return json_encode([
            'meta' => [
                'event_name' => 'subscription_created',
                'custom_data' => [
                    'subscription_id' => $subscriptionId,
                ],
            ],
            'data' => [
                'id' => 'ls-sub-123',
                'type' => 'subscriptions',
                'attributes' => [
                    'status' => 'active',
                    'renews_at' => '2026-07-25T00:00:00.000000Z',
                ],
            ],
        ], JSON_THROW_ON_ERROR);
    }

    private function buildOrderCreatedPayload(string $subscriptionId): string
    {
        return json_encode([
            'meta' => [
                'event_name' => 'order_created',
                'custom_data' => [
                    'subscription_id' => $subscriptionId,
                ],
            ],
            'data' => [
                'id' => '1',
                'type' => 'orders',
                'attributes' => [],
                'relationships' => [
                    'subscription' => [
                        'data' => [
                            'type' => 'subscriptions',
                            'id' => 'ls-sub-123',
                        ],
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);
    }

    /**
     * @return array{workspace: Workspace, subscription: Subscription}
     */
    private function createWorkspaceWithPendingSubscription(): array
    {
        $entityManager = $this->getEntityManager();

        $workspace = new Workspace();
        $workspace->setName('Webhook Test Workspace');

        $subscription = new Subscription();
        $subscription->setProvider('lemon_squeezy');
        $workspace->addSubscription($subscription);

        $entityManager->persist($workspace);
        $entityManager->persist($subscription);
        $entityManager->flush();

        return ['workspace' => $workspace, 'subscription' => $subscription];
    }

    private function getEntityManager(): EntityManagerInterface
    {
        return self::getContainer()->get('doctrine')->getManager();
    }
}
