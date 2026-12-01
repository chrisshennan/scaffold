<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller\Workspace;

use App\Entity\Workspace;
use DateTime;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use Scaffold\CoreBundle\Controller\Workspace\SubscriptionController;
use Scaffold\CoreBundle\Entity\Subscription;
use Scaffold\CoreBundle\Entity\User;
use Scaffold\CoreBundle\Enum\WorkspaceSubscriptionStatus;
use Scaffold\CoreBundle\Repository\SubscriptionRepository;
use Scaffold\CoreBundle\Subscription\LemonSqueezySubscriptionProvider;
use Scaffold\CoreBundle\Subscription\SubscriptionProviderInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * @internal
 */
#[CoversClass(SubscriptionController::class)]
final class SubscriptionControllerTest extends WebTestCase
{
    private const string APP_HOST = 'app.scaffold.localhost';

    public function testCancelRedirectsWhenNoActiveSubscription(): void
    {
        $client = self::createClient();

        ['user' => $user, 'workspace' => $workspace] = $this->createWorkspaceWithOwner();
        $client->loginUser($user);

        $this->request($client, 'GET', $workspace, '/subscription/cancel');

        self::assertResponseRedirects(sprintf('/workspace/%s/subscribe', $workspace->getId()));
    }

    public function testCancelConfirmPageRendersForActiveSubscription(): void
    {
        $client = self::createClient();

        ['user' => $user, 'workspace' => $workspace] = $this->createWorkspaceWithOwnerAndSubscription(new DateTimeImmutable());

        $client->loginUser($user);
        $this->request($client, 'GET', $workspace, '/subscription/cancel');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Cancel Subscription');
    }

    public function testCancelWithinRefundWindowRefundsAndCancelsImmediately(): void
    {
        $client = self::createClient();

        ['user' => $user, 'workspace' => $workspace, 'subscription' => $subscription] = $this->createWorkspaceWithOwnerAndSubscription(
            new DateTimeImmutable('-13 days'),
        );

        $client->disableReboot();
        $fakeProvider = new FakeSubscriptionProvider();
        self::getContainer()->set(LemonSqueezySubscriptionProvider::class, $fakeProvider);

        $client->loginUser($user);
        $crawler = $this->request($client, 'GET', $workspace, '/subscription/cancel');
        $form = $crawler->selectButton('Cancel subscription')->form([
            'subscription_cancel[reason]' => 'Too expensive',
        ]);
        $client->submit($form);

        self::assertResponseRedirects('/admin');
        self::assertSame([$subscription->getSubscriptionIdentifier()], $fakeProvider->refunded);
        self::assertSame([$subscription->getSubscriptionIdentifier()], $fakeProvider->cancelled);

        $entityManager = $this->getEntityManager();
        $entityManager->clear();

        /** @var SubscriptionRepository $subscriptionRepository */
        $subscriptionRepository = $entityManager->getRepository(Subscription::class);
        $reloaded = $subscriptionRepository->find($subscription->getId());

        self::assertSame(WorkspaceSubscriptionStatus::CANCELLED, $reloaded->getSubscriptionStatus());
        self::assertSame('Too expensive', $reloaded->getCancellationReason());
        self::assertNotNull($reloaded->getCancelledAt());

        self::assertEmailCount(1);
    }

    public function testCancelAfterRefundWindowKeepsAccessUntilExpiryWithoutRefund(): void
    {
        $client = self::createClient();

        ['user' => $user, 'workspace' => $workspace, 'subscription' => $subscription] = $this->createWorkspaceWithOwnerAndSubscription(
            new DateTimeImmutable('-15 days'),
        );
        $expiresAt = $subscription->getExpiresAt();

        $client->disableReboot();
        $fakeProvider = new FakeSubscriptionProvider();
        self::getContainer()->set(LemonSqueezySubscriptionProvider::class, $fakeProvider);

        $client->loginUser($user);
        $crawler = $this->request($client, 'GET', $workspace, '/subscription/cancel');
        $form = $crawler->selectButton('Cancel subscription')->form([
            'subscription_cancel[reason]' => '',
        ]);
        $client->submit($form);

        self::assertResponseRedirects('/admin');
        self::assertSame([], $fakeProvider->refunded);
        self::assertSame([$subscription->getSubscriptionIdentifier()], $fakeProvider->cancelled);

        $entityManager = $this->getEntityManager();
        $entityManager->clear();

        /** @var SubscriptionRepository $subscriptionRepository */
        $subscriptionRepository = $entityManager->getRepository(Subscription::class);
        $reloaded = $subscriptionRepository->find($subscription->getId());

        self::assertSame(WorkspaceSubscriptionStatus::CANCELLED, $reloaded->getSubscriptionStatus());
        self::assertSame($expiresAt->format('Y-m-d H:i:s'), $reloaded->getExpiresAt()->format('Y-m-d H:i:s'));

        self::assertEmailCount(1);
    }

    public function testAccessDeniedForWorkspaceUserIsNotAMemberOf(): void
    {
        $client = self::createClient();

        ['user' => $intruder] = $this->createWorkspaceWithOwner();
        ['workspace' => $otherWorkspace] = $this->createWorkspaceWithOwnerAndSubscription(new DateTimeImmutable());

        $client->loginUser($intruder);
        $this->request($client, 'GET', $otherWorkspace, '/subscription/cancel');

        self::assertResponseStatusCodeSame(403);
    }

    private function request(object $client, string $method, Workspace $workspace, string $suffix): object
    {
        return $client->request($method, sprintf('/workspace/%s%s', $workspace->getId(), $suffix), server: ['HTTP_HOST' => self::APP_HOST]);
    }

    /**
     * @return array{workspace: Workspace, user: User}
     */
    private function createWorkspaceWithOwner(): array
    {
        $entityManager = $this->getEntityManager();

        $user = new User();
        $user->setEmail('owner-'.bin2hex(random_bytes(4)).'@example.com');
        $user->setFirstName('Owner');
        $user->setSurname('User');
        $user->setPassword('hashed-password');
        $user->setRoles(['ROLE_WORKSPACE_ADMIN']);
        $user->setIsVerified(true);
        $user->setCreatedAt(new DateTime());
        $user->setUpdatedAt(new DateTime());

        $workspace = new Workspace();
        $workspace->setName('Subscription Test Workspace');
        $workspace->addUser($user);

        $entityManager->persist($user);
        $entityManager->persist($workspace);
        $entityManager->flush();

        return ['workspace' => $workspace, 'user' => $user];
    }

    /**
     * @return array{workspace: Workspace, user: User, subscription: Subscription}
     */
    private function createWorkspaceWithOwnerAndSubscription(DateTimeImmutable $activatedAt): array
    {
        ['workspace' => $workspace, 'user' => $user] = $this->createWorkspaceWithOwner();

        $entityManager = $this->getEntityManager();

        $subscription = new Subscription();
        $subscription->setProvider('lemon_squeezy');
        $subscription->setSubscriptionIdentifier('ls-sub-'.bin2hex(random_bytes(4)));
        $subscription->setSubscriptionStatus(WorkspaceSubscriptionStatus::ACTIVE);
        $subscription->setActivatedAt($activatedAt);
        $subscription->setExpiresAt($activatedAt->modify('+1 month'));
        $subscription->setMetadata(['plan_name' => 'Monthly']);
        $workspace->addSubscription($subscription);

        $entityManager->persist($subscription);
        $entityManager->flush();

        return ['workspace' => $workspace, 'user' => $user, 'subscription' => $subscription];
    }

    private function getEntityManager(): EntityManagerInterface
    {
        return self::getContainer()->get('doctrine')->getManager();
    }
}

final class FakeSubscriptionProvider implements SubscriptionProviderInterface
{
    /** @var list<string> */
    public array $cancelled = [];

    /** @var list<string> */
    public array $refunded = [];

    public function createCheckoutUrl(
        string $userEmail,
        string $redirectUrl,
        string $variantId,
        array $customData = [],
    ): string {
        return 'https://checkout.lemonsqueezy.com/buy/test';
    }

    public function cancelSubscription(string $subscriptionIdentifier): void
    {
        $this->cancelled[] = $subscriptionIdentifier;
    }

    public function refundSubscription(string $subscriptionIdentifier): void
    {
        $this->refunded[] = $subscriptionIdentifier;
    }
}
