<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Event\Webhook;

use Scaffold\CoreBundle\Entity\Webhook;

final class SubscriptionUpdatedEvent
{
    public function __construct(
        private readonly Webhook $webhook,
    ) {
    }

    public function getWebhook(): Webhook
    {
        return $this->webhook;
    }
}
