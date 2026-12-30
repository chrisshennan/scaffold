<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\Service\Newsletter;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Scaffold\CoreBundle\DTO\Config\SiteConfiguration;
use Scaffold\CoreBundle\Exception\InvalidNewsletterEmailException;
use Scaffold\CoreBundle\Exception\NewsletterSubscribeException;
use Scaffold\CoreBundle\Service\Newsletter\BeehiivNewsletterSubscriber;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * @internal
 */
#[CoversClass(BeehiivNewsletterSubscriber::class)]
final class BeehiivNewsletterSubscriberTest extends TestCase
{
    public function testSubscribePostsToBeehiivWithConfiguredCredentials(): void
    {
        $captured = [];
        $client = new MockHttpClient(function (string $method, string $url, array $options) use (&$captured): MockResponse {
            $captured = ['method' => $method, 'url' => $url, 'options' => $options];

            return new MockResponse('{"data":{"status":"validating"}}', ['http_code' => 201]);
        });

        $this->createSubscriber($client)->subscribe('reader@example.com');

        self::assertSame('POST', $captured['method']);
        self::assertSame('https://api.beehiiv.com/v2/publications/pub_123/subscriptions', $captured['url']);
        self::assertContains('Authorization: Bearer key-abc', $captured['options']['headers']);
        $body = json_decode((string) $captured['options']['body'], true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('reader@example.com', $body['email']);
        self::assertSame('free', $body['tier']);
    }

    public function testInvalidEmailFormatResponseThrowsInvalidEmailException(): void
    {
        $client = new MockHttpClient(new MockResponse('{"errors":[{"code":"INVALID_EMAIL_FORMAT"}]}', ['http_code' => 400]));

        $this->expectException(InvalidNewsletterEmailException::class);

        $this->createSubscriber($client)->subscribe('bad');
    }

    public function testInvalidStatusInSuccessResponseThrowsInvalidEmailException(): void
    {
        $client = new MockHttpClient(new MockResponse('{"data":{"status":"invalid"}}', ['http_code' => 201]));

        $this->expectException(InvalidNewsletterEmailException::class);

        $this->createSubscriber($client)->subscribe('bad@example.com');
    }

    public function testServerErrorThrowsGenericException(): void
    {
        $client = new MockHttpClient(new MockResponse('oops', ['http_code' => 500]));

        try {
            $this->createSubscriber($client)->subscribe('reader@example.com');
            self::fail('Expected exception');
        } catch (NewsletterSubscribeException $exception) {
            self::assertNotInstanceOf(InvalidNewsletterEmailException::class, $exception);
        }
    }

    public function testTransportFailureThrowsGenericException(): void
    {
        $client = new MockHttpClient(static fn (): MockResponse => throw new TransportException('down'));

        $this->expectException(NewsletterSubscribeException::class);

        $this->createSubscriber($client)->subscribe('reader@example.com');
    }

    public function testMissingConfigurationThrowsWithoutCallingBeehiiv(): void
    {
        $client = new MockHttpClient();
        $subscriber = new BeehiivNewsletterSubscriber($client, new NullLogger(), new SiteConfiguration('Site', 'Strap', 'a@example.com'), '', '');

        try {
            $subscriber->subscribe('reader@example.com');
            self::fail('Expected exception');
        } catch (NewsletterSubscribeException) {
            self::assertSame(0, $client->getRequestsCount());
        }
    }

    private function createSubscriber(MockHttpClient $client): BeehiivNewsletterSubscriber
    {
        return new BeehiivNewsletterSubscriber(
            $client,
            new NullLogger(),
            new SiteConfiguration('Site', 'Strap', 'a@example.com'),
            'key-abc',
            'pub_123',
        );
    }
}
