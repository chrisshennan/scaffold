<?php

declare(strict_types=1);

namespace App\Tests\Functional\EventListener;

use App\Entity\Workspace;
use DateTime;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use Scaffold\CoreBundle\Entity\Subscription;
use Scaffold\CoreBundle\Entity\User;
use Scaffold\CoreBundle\Enum\WorkspaceSubscriptionStatus;
use Scaffold\CoreBundle\EventListener\SubscriptionEnforcementListener;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * @internal
 */
#[CoversClass(SubscriptionEnforcementListener::class)]
final class SubscriptionEnforcementListenerTest extends WebTestCase
{
    private const string APP_HOST = 'app.scaffold.localhost';

    public function testWorkspaceAdminWithNoSubscriptionIsRedirectedToSubscribe(): void
    {
        $client = self::createClient();

        ['user' => $user, 'workspace' => $workspace] = $this->createWorkspaceWithOwner();
        $client->loginUser($user);

        $this->request($client, $workspace, '/subscription/cancel');

        self::assertResponseRedirects(sprintf('/workspace/%s/subscribe', $workspace->getId()));
    }

    public function testWorkspaceAdminWithActiveSubscriptionPassesThrough(): void
    {
        $client = self::createClient();

        ['user' => $user, 'workspace' => $workspace] = $this->createWorkspaceWithOwner();

        $em = $this->getEntityManager();
        $subscription = $this->makeSubscription(WorkspaceSubscriptionStatus::ACTIVE);
        $workspace->addSubscription($subscription);
        $em->persist($subscription);
        $em->flush();

        $client->loginUser($user);
        $this->request($client, $workspace, '/subscription/cancel');

        self::assertResponseStatusCodeSame(200);
    }

    public function testWorkspaceAdminWithCancelledSubscriptionWithinPeriodPassesThrough(): void
    {
        $client = self::createClient();

        ['user' => $user, 'workspace' => $workspace] = $this->createWorkspaceWithOwner();

        $em = $this->getEntityManager();
        $subscription = $this->makeSubscription(WorkspaceSubscriptionStatus::CANCELLED);
        $subscription->setExpiresAt(new DateTimeImmutable('+1 month'));
        $workspace->addSubscription($subscription);
        $em->persist($subscription);
        $em->flush();

        $client->loginUser($user);
        $this->request($client, $workspace, '/subscription/cancel');

        // The listener passes this through (hasValidSubscription() is true for a
        // cancelled-but-not-yet-expired subscription) - the redirect to /admin that
        // does happen comes from SubscriptionController::cancel()'s own business logic
        // (no *active* subscription left to cancel), not from the enforcement listener.
        self::assertResponseRedirects('/admin');
    }

    public function testWorkspaceAdminWithExpiredSubscriptionIsRedirectedWithFlash(): void
    {
        $client = self::createClient();

        ['user' => $user, 'workspace' => $workspace] = $this->createWorkspaceWithOwner();

        $em = $this->getEntityManager();
        $subscription = $this->makeSubscription(WorkspaceSubscriptionStatus::EXPIRED);
        $workspace->addSubscription($subscription);
        $em->persist($subscription);
        $em->flush();

        $client->loginUser($user);
        $this->request($client, $workspace, '/subscription/cancel');

        self::assertResponseRedirects(sprintf('/workspace/%s/subscribe', $workspace->getId()));

        $client->followRedirect();

        self::assertSelectorTextContains('body', 'Your subscription has expired');
    }

    public function testWorkspaceAdminWithCancelledPastExpiryIsRedirectedWithFlash(): void
    {
        $client = self::createClient();

        ['user' => $user, 'workspace' => $workspace] = $this->createWorkspaceWithOwner();

        $em = $this->getEntityManager();
        $subscription = $this->makeSubscription(WorkspaceSubscriptionStatus::CANCELLED);
        $subscription->setExpiresAt(new DateTimeImmutable('-1 day'));
        $workspace->addSubscription($subscription);
        $em->persist($subscription);
        $em->flush();

        $client->loginUser($user);
        $this->request($client, $workspace, '/subscription/cancel');

        self::assertResponseRedirects(sprintf('/workspace/%s/subscribe', $workspace->getId()));

        $client->followRedirect();

        self::assertSelectorTextContains('body', 'Your subscription has expired');
    }

    public function testWorkspaceSubscribePathIsAlwaysAccessible(): void
    {
        $client = self::createClient();

        ['user' => $user, 'workspace' => $workspace] = $this->createWorkspaceWithOwner();
        $client->loginUser($user);

        $this->request($client, $workspace, '/subscribe');

        self::assertResponseIsSuccessful();
    }

    public function testNonUuidWorkspaceIdDoesNotThrow(): void
    {
        $client = self::createClient();

        ['user' => $user] = $this->createWorkspaceWithOwner();
        $client->loginUser($user);

        $client->request('GET', '/workspace/not-a-uuid/subscription/cancel', server: ['HTTP_HOST' => self::APP_HOST]);

        self::assertResponseStatusCodeSame(404);
    }

    public function testEnforcementDoesNotLeakStatusOfWorkspaceUserIsNotAMemberOf(): void
    {
        $client = self::createClient();

        ['user' => $intruder] = $this->createWorkspaceWithOwner();
        ['workspace' => $otherWorkspace] = $this->createWorkspaceWithOwner();

        $client->loginUser($intruder);
        $this->request($client, $otherWorkspace, '/subscription/cancel');

        // Not a member, so the listener must not redirect based on the other
        // workspace's subscription state - authorization denies it instead.
        self::assertResponseStatusCodeSame(403);
    }

    private function request(object $client, Workspace $workspace, string $suffix): void
    {
        $client->request('GET', sprintf('/workspace/%s%s', $workspace->getId(), $suffix), server: ['HTTP_HOST' => self::APP_HOST]);
    }

    /**
     * @return array{workspace: Workspace, user: User}
     */
    private function createWorkspaceWithOwner(): array
    {
        $em = $this->getEntityManager();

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
        $workspace->setName('Enforcement Test Workspace');
        $workspace->addUser($user);

        $em->persist($user);
        $em->persist($workspace);
        $em->flush();

        return ['workspace' => $workspace, 'user' => $user];
    }

    private function makeSubscription(WorkspaceSubscriptionStatus $status): Subscription
    {
        $subscription = new Subscription();
        $subscription->setProvider('lemon_squeezy');
        $subscription->setSubscriptionStatus($status);

        return $subscription;
    }

    private function getEntityManager(): EntityManagerInterface
    {
        return self::getContainer()->get('doctrine')->getManager();
    }
}
