<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Event;

use Scaffold\CoreBundle\Entity\AbstractSubscription;
use Scaffold\CoreBundle\Entity\AbstractWorkspace;

final class SubscriptionCancelledEvent
{
    public function __construct(
        private readonly AbstractSubscription $subscription,
        private readonly AbstractWorkspace $workspace,
        private readonly bool $refunded,
    ) {
    }

    public function getSubscription(): AbstractSubscription
    {
        return $this->subscription;
    }

    public function getWorkspace(): AbstractWorkspace
    {
        return $this->workspace;
    }

    public function isRefunded(): bool
    {
        return $this->refunded;
    }
}
