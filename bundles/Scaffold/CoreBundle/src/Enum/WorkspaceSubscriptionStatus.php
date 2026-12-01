<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Enum;

enum WorkspaceSubscriptionStatus: string
{
    case PENDING = 'pending';
    case ACTIVE = 'active';
    case CANCELLED = 'cancelled';
    case EXPIRED = 'expired';
    case SUSPENDED = 'suspended';
}
