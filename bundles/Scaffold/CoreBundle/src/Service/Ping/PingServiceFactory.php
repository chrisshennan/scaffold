<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Service\Ping;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

class PingServiceFactory
{
    /** @param iterable<PingServiceInterface> $services */
    public function __construct(
        #[AutowireIterator('scaffold.ping_service')]
        private readonly iterable $services,
    ) {
    }

    public function forUrl(string $url): ?PingServiceInterface
    {
        foreach ($this->services as $service) {
            if ($service->supports($url)) {
                return $service;
            }
        }

        return null;
    }
}
