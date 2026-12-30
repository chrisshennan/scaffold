<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Workspace;

use Scaffold\CoreBundle\Entity\AbstractWorkspace;

/**
 * A workspace a request addresses, plus where to send it to start a subscription.
 */
final readonly class ResolvedWorkspace
{
    public function __construct(
        public AbstractWorkspace $workspace,
        public string $subscribeUrl,
    ) {
    }
}
