<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Service\Newsletter;

use Override;
use Psr\Log\LoggerInterface;
use Scaffold\CoreBundle\DTO\Config\SiteConfiguration;
use Scaffold\CoreBundle\Exception\InvalidNewsletterEmailException;
use Scaffold\CoreBundle\Exception\NewsletterSubscribeException;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class BeehiivNewsletterSubscriber implements NewsletterSubscriberInterface
{
    private const string API_BASE_URL = 'https://api.beehiiv.com/v2';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
        private readonly SiteConfiguration $site,
        private readonly string $apiKey,
        private readonly string $publicationId,
    ) {
    }

    #[Override]
    public function subscribe(string $email): void
    {
        if ($this->apiKey === '' || $this->publicationId === '') {
            $this->logger->error('Beehiiv newsletter subscription skipped: API key or publication id not configured');

            throw new NewsletterSubscribeException('Beehiiv is not configured');
        }

        try {
            $response = $this->httpClient->request(
                'POST',
                sprintf('%s/publications/%s/subscriptions', self::API_BASE_URL, rawurlencode($this->publicationId)),
                [
                    'auth_bearer' => $this->apiKey,
                    'json' => [
                        'email' => $email,
                        'send_welcome_email' => true,
                        'utm_source' => $this->site->name,
                        'utm_medium' => 'newsletter-cta',
                        'tier' => 'free',
                    ],
                    'timeout' => 10.0,
                ],
            );

            $statusCode = $response->getStatusCode();
            $body = $response->toArray(false);
        } catch (ExceptionInterface $exception) {
            $this->logger->error('Beehiiv newsletter subscription failed', ['exception' => $exception->getMessage()]);

            throw new NewsletterSubscribeException('Beehiiv request failed', 0, $exception);
        }

        $errorCode = $body['errors'][0]['code'] ?? null;
        if (($statusCode >= 400 && $statusCode < 500 && $errorCode === 'INVALID_EMAIL_FORMAT')
            || ($body['data']['status'] ?? null) === 'invalid') {
            throw new InvalidNewsletterEmailException('Beehiiv rejected the email address');
        }

        if ($statusCode < 200 || $statusCode >= 300) {
            $this->logger->error('Beehiiv newsletter subscription failed', ['status' => $statusCode, 'code' => $errorCode]);

            throw new NewsletterSubscribeException(sprintf('Beehiiv responded with HTTP %d', $statusCode));
        }
    }
}
