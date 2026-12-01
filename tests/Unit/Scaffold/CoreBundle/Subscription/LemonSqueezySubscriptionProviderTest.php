<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\Subscription;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Scaffold\CoreBundle\Subscription\LemonSqueezySubscriptionProvider;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * @internal
 */
#[CoversClass(LemonSqueezySubscriptionProvider::class)]
final class LemonSqueezySubscriptionProviderTest extends TestCase
{
    public function testCreateCheckoutUrlReturnsUrlFromApiResponse(): void
    {
        $checkoutUrl = 'https://checkout.lemonsqueezy.com/buy/abc123';

        $mockResponse = new MockResponse(json_encode([
            'data' => [
                'attributes' => [
                    'url' => $checkoutUrl,
                ],
            ],
        ]) ?: '', ['http_code' => 201]);

        $httpClient = new MockHttpClient($mockResponse);
        $provider = new LemonSqueezySubscriptionProvider($httpClient, 'test_key', '1');

        $result = $provider->createCheckoutUrl(
            userEmail: 'user@example.com',
            redirectUrl: 'https://example.com/workspace/subscribe/success',
            variantId: 'variant-99',
        );

        self::assertSame($checkoutUrl, $result);
    }

    public function testCreateCheckoutUrlSendsCorrectRequestBody(): void
    {
        $checkoutUrl = 'https://checkout.lemonsqueezy.com/buy/abc123';
        $capturedOptions = [];

        $mockResponse = new MockResponse(json_encode([
            'data' => ['attributes' => ['url' => $checkoutUrl]],
        ]) ?: '');

        $httpClient = new MockHttpClient(function (string $method, string $url, array $options) use ($mockResponse, &$capturedOptions): MockResponse {
            $capturedOptions = $options;

            return $mockResponse;
        });

        $provider = new LemonSqueezySubscriptionProvider($httpClient, 'test_api_key', 'store-1');

        $provider->createCheckoutUrl(
            userEmail: 'owner@example.com',
            redirectUrl: 'https://example.com/workspace/subscribe/success',
            variantId: 'variant-2',
            customData: ['subscription_id' => 'sub-uuid-789'],
        );

        $body = json_decode($capturedOptions['body'], true);

        self::assertSame('POST', $capturedOptions['http_method'] ?? 'POST');
        self::assertSame('checkouts', $body['data']['type']);
        self::assertSame('owner@example.com', $body['data']['attributes']['checkout_data']['email']);
        self::assertSame('sub-uuid-789', $body['data']['attributes']['checkout_data']['custom']['subscription_id']);
        self::assertArrayNotHasKey('workspace_id', $body['data']['attributes']['checkout_data']['custom']);
        self::assertSame('https://example.com/workspace/subscribe/success', $body['data']['attributes']['product_options']['redirect_url']);
        self::assertSame('stores', $body['data']['relationships']['store']['data']['type']);
        self::assertSame('store-1', $body['data']['relationships']['store']['data']['id']);
        self::assertSame('variants', $body['data']['relationships']['variant']['data']['type']);
        self::assertSame('variant-2', $body['data']['relationships']['variant']['data']['id']);
    }

    public function testCreateCheckoutUrlThrowsOnNon2xxResponse(): void
    {
        $mockResponse = new MockResponse('{"errors":[{"detail":"Unauthorized"}]}', ['http_code' => 401]);

        $httpClient = new MockHttpClient($mockResponse);
        $provider = new LemonSqueezySubscriptionProvider($httpClient, 'bad_key', '1');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/LemonSqueezy API error: HTTP 401/');

        $provider->createCheckoutUrl(
            userEmail: 'user@example.com',
            redirectUrl: 'https://example.com/workspace/subscribe/success',
            variantId: 'variant-99',
        );
    }

    public function testCreateCheckoutUrlThrowsWhenApiKeyIsWrong(): void
    {
        $mockResponse = new MockResponse('{"errors":[{"detail":"Unauthorized"}]}', ['http_code' => 403]);

        $httpClient = new MockHttpClient($mockResponse);
        $provider = new LemonSqueezySubscriptionProvider($httpClient, 'wrong_key', '1');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/LemonSqueezy API error: HTTP 403/');

        $provider->createCheckoutUrl('user@example.com', 'https://r.com', 'variant-99');
    }

    public function testCancelSubscriptionSendsDeleteToCorrectEndpoint(): void
    {
        $capturedMethod = null;
        $capturedUrl = null;

        $httpClient = new MockHttpClient(function (string $method, string $url) use (&$capturedMethod, &$capturedUrl): MockResponse {
            $capturedMethod = $method;
            $capturedUrl = $url;

            return new MockResponse('', ['http_code' => 200]);
        });

        $provider = new LemonSqueezySubscriptionProvider($httpClient, 'test_key', '1');
        $provider->cancelSubscription('ls-sub-123');

        self::assertSame('DELETE', $capturedMethod);
        self::assertSame('https://api.lemonsqueezy.com/v1/subscriptions/ls-sub-123', $capturedUrl);
    }

    public function testCancelSubscriptionThrowsOnNon2xxResponse(): void
    {
        $httpClient = new MockHttpClient(new MockResponse('', ['http_code' => 404]));
        $provider = new LemonSqueezySubscriptionProvider($httpClient, 'test_key', '1');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/LemonSqueezy API error: HTTP 404/');

        $provider->cancelSubscription('ls-sub-123');
    }

    public function testRefundSubscriptionLooksUpInvoiceThenIssuesRefund(): void
    {
        $requests = [];

        $httpClient = new MockHttpClient(function (string $method, string $url) use (&$requests): MockResponse {
            $requests[] = ['method' => $method, 'url' => $url];

            if (str_contains($url, '/subscription-invoices/')) {
                return new MockResponse('', ['http_code' => 200]);
            }

            return new MockResponse(json_encode([
                'data' => [
                    ['id' => 'invoice-789'],
                ],
            ]) ?: '', ['http_code' => 200]);
        });

        $provider = new LemonSqueezySubscriptionProvider($httpClient, 'test_key', '1');
        $provider->refundSubscription('ls-sub-123');

        self::assertCount(2, $requests);
        self::assertSame('GET', $requests[0]['method']);
        self::assertStringContainsString('/subscription-invoices', $requests[0]['url']);
        self::assertSame('POST', $requests[1]['method']);
        self::assertSame('https://api.lemonsqueezy.com/v1/subscription-invoices/invoice-789/refund', $requests[1]['url']);
    }

    public function testRefundSubscriptionThrowsWhenNoInvoiceFound(): void
    {
        $httpClient = new MockHttpClient(new MockResponse(json_encode(['data' => []]) ?: '', ['http_code' => 200]));
        $provider = new LemonSqueezySubscriptionProvider($httpClient, 'test_key', '1');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/No subscription invoice found/');

        $provider->refundSubscription('ls-sub-123');
    }

    public function testRefundSubscriptionThrowsOnNon2xxRefundResponse(): void
    {
        $httpClient = new MockHttpClient(function (string $method, string $url): MockResponse {
            if (str_contains($url, '/subscription-invoices/')) {
                return new MockResponse('', ['http_code' => 422]);
            }

            return new MockResponse(json_encode([
                'data' => [['id' => 'invoice-789']],
            ]) ?: '', ['http_code' => 200]);
        });

        $provider = new LemonSqueezySubscriptionProvider($httpClient, 'test_key', '1');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/LemonSqueezy API error: HTTP 422/');

        $provider->refundSubscription('ls-sub-123');
    }
}
