<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Enum;

enum WebhookStatus: string
{
    case RECEIVED = 'received';
    case DISPATCHED = 'dispatched';
    case PROCESSED = 'processed';
    case FAILED = 'failed';
    case SKIPPED = 'skipped';
}
