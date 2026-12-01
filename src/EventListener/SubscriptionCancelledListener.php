<?php

declare(strict_types=1);

namespace App\EventListener;

use Scaffold\CoreBundle\Context\SiteContext;
use Scaffold\CoreBundle\Entity\AbstractUser;
use Scaffold\CoreBundle\Event\SubscriptionCancelledEvent;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Throwable;

#[AsEventListener]
final class SubscriptionCancelledListener
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly SiteContext $siteContext,
    ) {
    }

    public function __invoke(SubscriptionCancelledEvent $event): void
    {
        $user = $event->getWorkspace()->getUsers()->first();

        if (!$user instanceof AbstractUser) {
            return;
        }

        $subscription = $event->getSubscription();
        $planName = $subscription->getMetadata()['plan_name'] ?? 'your subscription';
        $expiresAt = $subscription->getExpiresAt();

        $templateBase = $event->isRefunded()
            ? 'emails/subscription_cancelled_refunded'
            : 'emails/subscription_cancelled_period_end';

        try {
            $this->mailer->send((new TemplatedEmail())
                ->from(new Address($this->siteContext->site->contactEmail, $this->siteContext->site->name))
                ->to((string) $user->getEmail())
                ->subject(sprintf('Your %s subscription has been cancelled', $this->siteContext->site->name))
                ->htmlTemplate($templateBase.'.html.twig')
                ->textTemplate($templateBase.'.txt.twig')
                ->context([
                    'firstName' => $user->getFirstName(),
                    'planName' => $planName,
                    'expiresAt' => $expiresAt,
                ]));
        } catch (Throwable) {
            // Cancellation is already persisted; a failed email must not block it.
        }
    }
}
