<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller\Workspace;

use App\Entity\Workspace;
use DateTime;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use Scaffold\CoreBundle\Controller\Workspace\SubscribeController;
use Scaffold\CoreBundle\Entity\Subscription;
use Scaffold\CoreBundle\Entity\User;
use Scaffold\CoreBundle\Enum\WorkspaceSubscriptionStatus;
use Scaffold\CoreBundle\Repository\SubscriptionRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * @internal
 */
#[CoversClass(SubscribeController::class)]
final class SubscribeControllerTest extends WebTestCase
{
    private const string APP_HOST = 'app.scaffold.localhost';

    public function testSubscribePageShowsPlans(): void
    {
        $client = self::createClient();

        ['user' => $user, 'workspace' => $workspace] = $this->createWorkspaceWithOwner();
        $client->loginUser($user);

        $this->request($client, 'GET', $workspace, '/subscribe');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Monthly');
    }

    public function testSubscribePageRedirectsToAdminWhenActiveSubscription(): void
    {
        $client = self::createClient();

        ['user' => $user, 'workspace' => $workspace] = $this->createWorkspaceWithOwner();

        $entityManager = $this->getEntityManager();
        $subscription = new Subscription();
        $subscription->setProvider('lemon_squeezy');
        $subscription->setSubscriptionStatus(WorkspaceSubscriptionStatus::ACTIVE);
        $workspace->addSubscription($subscription);
        $entityManager->persist($subscription);
        $entityManager->flush();

        $client->loginUser($user);
        $this->request($client, 'GET', $workspace, '/subscribe');

        self::assertResponseRedirects('/admin');
    }

    public function testSubscribeRedirectsWhenCancelledButStillWithinGracePeriod(): void
    {
        $client = self::createClient();

        ['user' => $user, 'workspace' => $workspace] = $this->createWorkspaceWithOwner();

        $entityManager = $this->getEntityManager();
        $subscription = new Subscription();
        $subscription->setProvider('lemon_squeezy');
        $subscription->setSubscriptionStatus(WorkspaceSubscriptionStatus::CANCELLED);
        $subscription->setExpiresAt(new DateTimeImmutable('+10 days'));
        $workspace->addSubscription($subscription);
        $entityManager->persist($subscription);
        $entityManager->flush();

        $client->loginUser($user);
        $this->request($client, 'GET', $workspace, '/subscribe');

        self::assertResponseRedirects('/admin');
    }

    public function testSubscribePageAccessibleAfterGracePeriodExpires(): void
    {
        $client = self::createClient();

        ['user' => $user, 'workspace' => $workspace] = $this->createWorkspaceWithOwner();

        $entityManager = $this->getEntityManager();
        $subscription = new Subscription();
        $subscription->setProvider('lemon_squeezy');
        $subscription->setSubscriptionStatus(WorkspaceSubscriptionStatus::CANCELLED);
        $subscription->setExpiresAt(new DateTimeImmutable('-1 day'));
        $workspace->addSubscription($subscription);
        $entityManager->persist($subscription);
        $entityManager->flush();

        $client->loginUser($user);
        $this->request($client, 'GET', $workspace, '/subscribe');

        self::assertResponseIsSuccessful();
    }

    public function testSubscribeCheckoutReturns404ForInvalidPlanId(): void
    {
        $client = self::createClient();

        ['user' => $user, 'workspace' => $workspace] = $this->createWorkspaceWithOwner();
        $client->loginUser($user);

        $this->request($client, 'POST', $workspace, '/subscribe/nonexistent-plan');

        self::assertResponseStatusCodeSame(404);
    }

    public function testSubscribeCheckoutCreatesPendingSubscriptionRecord(): void
    {
        $client = self::createClient();

        ['user' => $user, 'workspace' => $workspace] = $this->createWorkspaceWithOwner();
        $client->loginUser($user);

        $this->request($client, 'POST', $workspace, '/subscribe/monthly-plan');

        self::assertResponseRedirects();

        $entityManager = $this->getEntityManager();
        $entityManager->clear();

        /** @var SubscriptionRepository $subscriptionRepository */
        $subscriptionRepository = $entityManager->getRepository(Subscription::class);
        $subscriptions = $subscriptionRepository->findBy(['workspace' => $workspace]);

        self::assertCount(1, $subscriptions);
        self::assertSame(WorkspaceSubscriptionStatus::PENDING, $subscriptions[0]->getSubscriptionStatus());
        self::assertSame('lemon_squeezy', $subscriptions[0]->getProvider());
        self::assertSame('monthly-plan', $subscriptions[0]->getMetadata()['plan_id']);
        self::assertSame('Monthly', $subscriptions[0]->getMetadata()['plan_name']);
        self::assertNotNull($subscriptions[0]->getId());
    }

    public function testSubscribeCheckoutRedirectsToExternalCheckoutUrl(): void
    {
        $client = self::createClient();

        ['user' => $user, 'workspace' => $workspace] = $this->createWorkspaceWithOwner();
        $client->loginUser($user);

        $this->request($client, 'POST', $workspace, '/subscribe/monthly-plan');

        self::assertResponseRedirects('https://checkout.lemonsqueezy.com/buy/test');
    }

    public function testSuccessPageRendersWhenSubscriptionPending(): void
    {
        $client = self::createClient();

        ['user' => $user, 'workspace' => $workspace] = $this->createWorkspaceWithOwner();
        $client->loginUser($user);

        $this->request($client, 'GET', $workspace, '/subscribe/success');

        self::assertResponseIsSuccessful();
    }

    public function testSuccessPageRedirectsToAdminWhenSubscriptionActive(): void
    {
        $client = self::createClient();

        ['user' => $user, 'workspace' => $workspace] = $this->createWorkspaceWithOwner();

        $entityManager = $this->getEntityManager();
        $subscription = new Subscription();
        $subscription->setProvider('lemon_squeezy');
        $subscription->setSubscriptionStatus(WorkspaceSubscriptionStatus::ACTIVE);
        $workspace->addSubscription($subscription);
        $entityManager->persist($subscription);
        $entityManager->flush();

        $client->loginUser($user);
        $this->request($client, 'GET', $workspace, '/subscribe/success');

        self::assertResponseRedirects('/admin');
    }

    public function testUnauthenticatedAccessToSubscribeRedirectsToLogin(): void
    {
        $client = self::createClient();

        ['workspace' => $workspace] = $this->createWorkspaceWithOwner();

        $this->request($client, 'GET', $workspace, '/subscribe');

        self::assertResponseRedirects('/admin/login');
    }

    public function testAccessDeniedForWorkspaceUserIsNotAMemberOf(): void
    {
        $client = self::createClient();

        ['user' => $intruder] = $this->createWorkspaceWithOwner();
        ['workspace' => $otherWorkspace] = $this->createWorkspaceWithOwner();

        $client->loginUser($intruder);
        $this->request($client, 'GET', $otherWorkspace, '/subscribe');

        self::assertResponseStatusCodeSame(403);
    }

    private function request(object $client, string $method, Workspace $workspace, string $suffix): void
    {
        $client->request($method, sprintf('/workspace/%s%s', $workspace->getId(), $suffix), server: ['HTTP_HOST' => self::APP_HOST]);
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
        $workspace->setName('Subscribe Test Workspace');
        $workspace->addUser($user);

        $entityManager->persist($user);
        $entityManager->persist($workspace);
        $entityManager->flush();

        return ['workspace' => $workspace, 'user' => $user];
    }

    private function getEntityManager(): EntityManagerInterface
    {
        return self::getContainer()->get('doctrine')->getManager();
    }
}
