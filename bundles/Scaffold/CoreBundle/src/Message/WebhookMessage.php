<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Message;

use Symfony\Component\Uid\UuidV7;

final readonly class WebhookMessage
{
    public function __construct(
        public UuidV7 $webhookId,
    ) {
    }
}
