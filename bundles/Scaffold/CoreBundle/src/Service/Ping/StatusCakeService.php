<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Service\Ping;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;

#[AutoconfigureTag('scaffold.ping_service')]
final class StatusCakeService implements PingServiceInterface
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function supports(string $url): bool
    {
        return str_contains($url, 'push.statuscake.com');
    }

    /**
     * @todo - resolve why ping in never getting to statuscake?
     */
    public function ping(string $url): void
    {
        try {
            $this->httpClient->request('GET', $url)->getStatusCode();
        } catch (Throwable $e) {
            $this->logger->error('StatusCake ping failed', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
