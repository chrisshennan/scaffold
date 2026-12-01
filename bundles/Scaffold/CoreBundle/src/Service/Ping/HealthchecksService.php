<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Service\Ping;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;

#[AutoconfigureTag('scaffold.ping_service')]
final class HealthchecksService implements PingServiceInterface
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function supports(string $url): bool
    {
        return str_contains($url, 'hc-ping.com');
    }

    public function ping(string $url): void
    {
        try {
            $this->httpClient->request('GET', $url)->getStatusCode();
        } catch (Throwable $e) {
            $this->logger->error('Healthchecks.io ping failed', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
