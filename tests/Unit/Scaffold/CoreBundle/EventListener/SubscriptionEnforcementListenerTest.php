<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\EventListener;

use App\Entity\Workspace;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Scaffold\CoreBundle\Entity\User;
use Scaffold\CoreBundle\EventListener\SubscriptionEnforcementListener;
use Scaffold\CoreBundle\Repository\WorkspaceRepository;
use Scaffold\CoreBundle\Workspace\PathWorkspaceResolver;
use Scaffold\CoreBundle\Workspace\ResolvedWorkspace;
use Scaffold\CoreBundle\Workspace\WorkspaceResolverInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * @internal
 */
#[CoversClass(SubscriptionEnforcementListener::class)]
final class SubscriptionEnforcementListenerTest extends TestCase
{
    private const string ID = '01968888-0000-7000-8000-000000000000';

    /**
     * @return iterable<string, array{string}>
     */
    public static function exemptPaths(): iterable
    {
        yield 'exact' => ['/workspace/'.self::ID.'/subscribe'];
        yield 'sub-path' => ['/workspace/'.self::ID.'/subscribe/success'];
        yield 'encoded exact' => ['/workspace/'.self::ID.'/subscr%69be'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function enforcedPaths(): iterable
    {
        yield 'prefix lookalike' => ['/workspace/'.self::ID.'/subscribers'];
        yield 'prefix lookalike 2' => ['/workspace/'.self::ID.'/subscribe-admin'];
        yield 'encoded workspace id' => ['/workspace/%30'.substr(self::ID, 1).'/dashboard'];
        yield 'encoded lookalike' => ['/workspace/'.self::ID.'/subscriber%73'];
    }

    #[DataProvider('exemptPaths')]
    public function testSubscribePathsAreExempt(string $path): void
    {
        $security = $this->createMock(Security::class);
        $security->expects(self::never())->method('isGranted');

        $event = $this->dispatch($path, $security, $this->createMock(WorkspaceRepository::class));

        self::assertFalse($event->hasResponse());
    }

    #[DataProvider('enforcedPaths')]
    public function testPathsMerelyStartingWithSubscribeAreEnforced(string $path): void
    {
        $user = new User();
        $workspace = new Workspace();
        $workspace->addUser($user);

        $security = $this->createMock(Security::class);
        $security->method('isGranted')->willReturn(true);
        $security->method('getUser')->willReturn($user);

        $repository = $this->createMock(WorkspaceRepository::class);
        $repository->method('find')->willReturn($workspace);

        $event = $this->dispatch($path, $security, $repository);

        self::assertTrue($event->hasResponse());
        self::assertInstanceOf(RedirectResponse::class, $event->getResponse());
    }

    public function testInvalidWorkspaceIdNeverReachesRepository(): void
    {
        $security = $this->createMock(Security::class);
        $security->method('isGranted')->willReturn(true);
        $security->method('getUser')->willReturn(new User());

        $repository = $this->createMock(WorkspaceRepository::class);
        $repository->expects(self::never())->method('find');

        $event = $this->dispatch('/workspace/not-a-uuid/anything', $security, $repository);

        self::assertFalse($event->hasResponse());
    }

    public function testRedirectsToTheSubscribeUrlGivenByTheResolver(): void
    {
        $user = new User();
        $workspace = new Workspace();
        $workspace->addUser($user);

        $security = $this->createMock(Security::class);
        $security->method('isGranted')->willReturn(true);
        $security->method('getUser')->willReturn($user);

        $resolver = $this->createStub(WorkspaceResolverInterface::class);
        $resolver->method('resolve')->willReturn(new ResolvedWorkspace($workspace, '/admin/subscribe'));

        $event = new RequestEvent(
            $this->createMock(HttpKernelInterface::class),
            Request::create('/admin/anything'),
            HttpKernelInterface::MAIN_REQUEST,
        );

        (new SubscriptionEnforcementListener($security, $resolver))($event);

        $response = $event->getResponse();
        self::assertInstanceOf(RedirectResponse::class, $response);
        self::assertSame('/admin/subscribe', $response->getTargetUrl());
    }

    public function testNoEnforcementWhenTheResolverFindsNoWorkspace(): void
    {
        $security = $this->createMock(Security::class);
        $security->expects(self::never())->method('isGranted');

        $resolver = $this->createStub(WorkspaceResolverInterface::class);
        $resolver->method('resolve')->willReturn(null);

        $event = new RequestEvent(
            $this->createMock(HttpKernelInterface::class),
            Request::create('/admin/anything'),
            HttpKernelInterface::MAIN_REQUEST,
        );

        (new SubscriptionEnforcementListener($security, $resolver))($event);

        self::assertFalse($event->hasResponse());
    }

    private function dispatch(string $path, Security $security, WorkspaceRepository $repository): RequestEvent
    {
        $event = new RequestEvent(
            $this->createMock(HttpKernelInterface::class),
            Request::create($path),
            HttpKernelInterface::MAIN_REQUEST,
        );

        (new SubscriptionEnforcementListener($security, new PathWorkspaceResolver($repository)))($event);

        return $event;
    }
}
