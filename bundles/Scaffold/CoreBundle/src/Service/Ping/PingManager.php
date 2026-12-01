<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Service\Ping;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ContainerBagInterface;

readonly class PingManager
{
    public function __construct(
        private PingServiceFactory $pingServiceFactory,
        private ContainerBagInterface $params,
        private LoggerInterface $logger,
    ) {
    }

    public function ping(string $channel): void
    {
        /** @var array<string, list<string>> $pingUrls */
        $pingUrls = $this->params->get('scaffold_core.monitoring.ping_urls');

        foreach ($pingUrls[$channel] ?? [] as $url) {
            $pingService = $this->pingServiceFactory->forUrl($url);

            if ($pingService !== null) {
                $pingService->ping($url);
            } else {
                $this->logger->warning('No ping service found for URL', ['url' => $url]);
            }
        }
    }
}
