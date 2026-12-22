<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\EventListener;

use Scaffold\CoreBundle\Security\AuthFeatures;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

use function in_array;

/**
 * Answers 404 (any method) for the registration / password reset URLs when switched off,
 * and for the bare /admin under path workspace routing.
 * Runs before the router (priority 32), so a POST to a GET-only route is a 404 rather than a 405.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 40)]
final readonly class DisabledAuthRoutesListener
{
    public function __construct(private AuthFeatures $authFeatures)
    {
    }

    public function __invoke(RequestEvent $event): void
    {
        // The error page is rendered as a sub-request for the same URL: leave it alone.
        if (!$event->isMainRequest()) {
            return;
        }

        $path = rtrim(rawurldecode($event->getRequest()->getPathInfo()), '/');

        if (in_array($path, $this->authFeatures->disabledPaths(), true)) {
            throw new NotFoundHttpException();
        }
    }
}
