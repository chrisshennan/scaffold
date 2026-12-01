<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Subscription;

use RuntimeException;
use stdClass;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class LemonSqueezySubscriptionProvider implements SubscriptionProviderInterface
{
    private const string API_BASE_URL = 'https://api.lemonsqueezy.com/v1';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        #[Autowire(env: 'LEMONSQUEEZY_API_KEY')]
        private readonly string $apiKey,
        #[Autowire(env: 'LEMONSQUEEZY_STORE_ID')]
        private readonly string $storeId,
    ) {
    }

    public function createCheckoutUrl(
        string $userEmail,
        string $redirectUrl,
        string $variantId,
        array $customData = [],
    ): string {
        $response = $this->httpClient->request('POST', self::API_BASE_URL.'/checkouts', [
            'headers' => [
                'Authorization' => 'Bearer '.$this->apiKey,
                'Accept' => 'application/vnd.api+json',
                'Content-Type' => 'application/vnd.api+json',
            ],
            'json' => [
                'data' => [
                    'type' => 'checkouts',
                    'attributes' => [
                        'checkout_data' => [
                            'email' => $userEmail,
                            'custom' => $customData,
                        ],
                        'product_options' => [
                            'redirect_url' => $redirectUrl,
                        ],
                    ],
                    'relationships' => [
                        'store' => [
                            'data' => ['type' => 'stores', 'id' => $this->storeId],
                        ],
                        'variant' => [
                            'data' => ['type' => 'variants', 'id' => $variantId],
                        ],
                    ],
                ],
            ],
        ]);

        $statusCode = $response->getStatusCode();
        if ($statusCode < 200 || $statusCode >= 300) {
            throw new RuntimeException(sprintf('LemonSqueezy API error: HTTP %d', $statusCode));
        }

        return $response->toArray()['data']['attributes']['url'];
    }

    public function cancelSubscription(string $subscriptionIdentifier): void
    {
        $response = $this->httpClient->request(
            'DELETE',
            self::API_BASE_URL.'/subscriptions/'.$subscriptionIdentifier,
            [
                'headers' => [
                    'Authorization' => 'Bearer '.$this->apiKey,
                    'Accept' => 'application/vnd.api+json',
                    'Content-Type' => 'application/vnd.api+json',
                ],
            ],
        );

        $statusCode = $response->getStatusCode();
        if ($statusCode < 200 || $statusCode >= 300) {
            throw new RuntimeException(sprintf('LemonSqueezy API error: HTTP %d', $statusCode));
        }
    }

    public function refundSubscription(string $subscriptionIdentifier): void
    {
        $invoiceId = $this->findLatestSubscriptionInvoiceId($subscriptionIdentifier);

        $response = $this->httpClient->request(
            'POST',
            self::API_BASE_URL.'/subscription-invoices/'.$invoiceId.'/refund',
            [
                'headers' => [
                    'Authorization' => 'Bearer '.$this->apiKey,
                    'Accept' => 'application/vnd.api+json',
                    'Content-Type' => 'application/vnd.api+json',
                ],
                'json' => [
                    'data' => [
                        'type' => 'subscription-invoices',
                        'id' => $invoiceId,
                        'attributes' => new stdClass(),
                    ],
                ],
            ],
        );

        $statusCode = $response->getStatusCode();
        if ($statusCode < 200 || $statusCode >= 300) {
            throw new RuntimeException(sprintf('LemonSqueezy API error: HTTP %d', $statusCode));
        }
    }

    private function findLatestSubscriptionInvoiceId(string $subscriptionIdentifier): string
    {
        $response = $this->httpClient->request(
            'GET',
            self::API_BASE_URL.'/subscription-invoices',
            [
                'headers' => [
                    'Authorization' => 'Bearer '.$this->apiKey,
                    'Accept' => 'application/vnd.api+json',
                ],
                'query' => [
                    'filter[subscription_id]' => $subscriptionIdentifier,
                ],
            ],
        );

        $statusCode = $response->getStatusCode();
        if ($statusCode < 200 || $statusCode >= 300) {
            throw new RuntimeException(sprintf('LemonSqueezy API error: HTTP %d', $statusCode));
        }

        $invoices = $response->toArray()['data'] ?? [];
        $invoiceId = $invoices[0]['id'] ?? null;

        if ($invoiceId === null) {
            throw new RuntimeException(sprintf('No subscription invoice found for subscription %s', $subscriptionIdentifier));
        }

        return $invoiceId;
    }
}
