<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\EventListener;

use DateTimeImmutable;
use Scaffold\CoreBundle\Entity\AbstractUser;
use Scaffold\CoreBundle\Entity\AbstractWorkspace;
use Scaffold\CoreBundle\Enum\WorkspaceSubscriptionStatus;
use Scaffold\CoreBundle\Workspace\ResolvedWorkspace;
use Scaffold\CoreBundle\Workspace\WorkspaceResolverInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::REQUEST, priority: -10)]
final class SubscriptionEnforcementListener
{
    public function __construct(
        private readonly Security $security,
        private readonly WorkspaceResolverInterface $workspaceResolver,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $resolved = $this->workspaceResolver->resolve($event->getRequest());
        if (!$resolved instanceof ResolvedWorkspace) {
            return;
        }

        if (!$this->security->isGranted('ROLE_WORKSPACE_ADMIN')) {
            return;
        }

        $user = $this->security->getUser();
        if (!$user instanceof AbstractUser) {
            return;
        }

        $workspace = $resolved->workspace;
        if (!$workspace->getUsers()->contains($user)) {
            // Not the user's workspace - let routing/authorization handle the 404/403.
            return;
        }

        if ($workspace->hasValidSubscription()) {
            return;
        }

        if ($this->hasExpiredSubscription($workspace)) {
            $session = $event->getRequest()->getSession();
            if ($session instanceof FlashBagAwareSessionInterface) {
                $session->getFlashBag()->add(
                    'warning',
                    'Your subscription has expired, please renew to continue.',
                );
            }
        }

        $event->setResponse(new RedirectResponse($resolved->subscribeUrl));
    }

    private function hasExpiredSubscription(AbstractWorkspace $workspace): bool
    {
        $now = new DateTimeImmutable();

        foreach ($workspace->getSubscriptions() as $subscription) {
            $status = $subscription->getSubscriptionStatus();

            if ($status === WorkspaceSubscriptionStatus::EXPIRED
                || $status === WorkspaceSubscriptionStatus::SUSPENDED) {
                return true;
            }

            if ($status === WorkspaceSubscriptionStatus::CANCELLED) {
                $expiresAt = $subscription->getExpiresAt();
                if ($expiresAt !== null && $expiresAt <= $now) {
                    return true;
                }
            }
        }

        return false;
    }
}
