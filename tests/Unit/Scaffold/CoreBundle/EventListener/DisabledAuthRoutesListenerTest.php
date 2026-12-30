<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\EventListener;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Scaffold\CoreBundle\Enum\WorkspaceRouting;
use Scaffold\CoreBundle\EventListener\DisabledAuthRoutesListener;
use Scaffold\CoreBundle\Security\AuthFeatures;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * @internal
 */
#[CoversClass(DisabledAuthRoutesListener::class)]
final class DisabledAuthRoutesListenerTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function guardedPaths(): iterable
    {
        foreach (['/register', '/register/thank-you', '/verify/email', '/forgot-password', '/forgot-password/sent', '/reset-password', '/register/', '/admin', '/admin/'] as $path) {
            yield $path => [$path];
        }
    }

    #[DataProvider('guardedPaths')]
    public function testPathsStayAvailableWithBundleDefaults(string $path): void
    {
        $listener = new DisabledAuthRoutesListener(new AuthFeatures());

        $listener($this->event($path));

        $this->expectNotToPerformAssertions();
    }

    #[DataProvider('guardedPaths')]
    public function testPathsReturn404WhenSwitchedOffAndPathRouting(string $path): void
    {
        $listener = new DisabledAuthRoutesListener(new AuthFeatures(false, false, WorkspaceRouting::PATH));

        $this->expectException(NotFoundHttpException::class);
        $listener($this->event($path));
    }

    public function testOtherPathsAreUntouchedWhenDisabled(): void
    {
        $listener = new DisabledAuthRoutesListener(new AuthFeatures(false, false, WorkspaceRouting::PATH));

        $listener($this->event('/admin/login'));
        $listener($this->event('/admin/logout'));
        $listener($this->event('/administrator'));
        $listener($this->event('/site-admin'));
        $listener($this->event('/registered-nurses'));
        $listener($this->event('/'));

        $this->expectNotToPerformAssertions();
    }

    private function event(string $path): RequestEvent
    {
        $request = Request::create($path);

        return new RequestEvent($this->createStub(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
    }
}
