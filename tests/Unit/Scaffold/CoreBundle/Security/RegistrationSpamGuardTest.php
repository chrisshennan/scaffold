<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\Security;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Scaffold\CoreBundle\Security\RegistrationSpamGuard;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * @internal
 */
#[CoversClass(RegistrationSpamGuard::class)]
final class RegistrationSpamGuardTest extends TestCase
{
    private const string KERNEL_SECRET = 'test_secret';

    public function testHoneypotFilledIsSpam(): void
    {
        $httpClient = new MockHttpClient();
        $spamGuard = new RegistrationSpamGuard($httpClient, new NullLogger(), self::KERNEL_SECRET);

        $formToken = $spamGuard->createFormToken();

        self::assertTrue($spamGuard->isSpam('i-am-a-bot', $formToken, 'someone@example.com'));
    }

    public function testHoneypotFilledMakesZeroHttpRequests(): void
    {
        $httpClient = new MockHttpClient();
        $spamGuard = new RegistrationSpamGuard($httpClient, new NullLogger(), self::KERNEL_SECRET);

        $spamGuard->isSpam('i-am-a-bot', 'irrelevant', 'someone@example.com');

        self::assertSame(0, $httpClient->getRequestsCount());
    }

    public function testMissingFormTokenIsSpam(): void
    {
        $httpClient = new MockHttpClient();
        $spamGuard = new RegistrationSpamGuard($httpClient, new NullLogger(), self::KERNEL_SECRET);

        self::assertTrue($spamGuard->isSpam(null, null, 'someone@example.com'));
    }

    public function testMalformedFormTokenIsSpam(): void
    {
        $httpClient = new MockHttpClient();
        $spamGuard = new RegistrationSpamGuard($httpClient, new NullLogger(), self::KERNEL_SECRET);

        self::assertTrue($spamGuard->isSpam(null, 'not-a-valid-token', 'someone@example.com'));
    }

    public function testTamperedSignatureIsSpam(): void
    {
        $httpClient = new MockHttpClient();
        $spamGuard = new RegistrationSpamGuard($httpClient, new NullLogger(), self::KERNEL_SECRET);

        $timestamp = time() - 10;
        $tamperedToken = sprintf('%d.%s', $timestamp, str_repeat('a', 64));

        self::assertTrue($spamGuard->isSpam(null, $tamperedToken, 'someone@example.com'));
    }

    public function testTokenYoungerThanMinSecondsIsSpam(): void
    {
        $httpClient = new MockHttpClient();
        $spamGuard = new RegistrationSpamGuard($httpClient, new NullLogger(), self::KERNEL_SECRET);

        $timestamp = time();
        $token = sprintf('%d.%s', $timestamp, hash_hmac('sha256', (string) $timestamp, self::KERNEL_SECRET));

        self::assertTrue($spamGuard->isSpam(null, $token, 'someone@example.com'));
    }

    public function testTokenOlderThanMaxSecondsIsSpam(): void
    {
        $httpClient = new MockHttpClient();
        $spamGuard = new RegistrationSpamGuard($httpClient, new NullLogger(), self::KERNEL_SECRET);

        $timestamp = time() - 3601;
        $token = sprintf('%d.%s', $timestamp, hash_hmac('sha256', (string) $timestamp, self::KERNEL_SECRET));

        self::assertTrue($spamGuard->isSpam(null, $token, 'someone@example.com'));
    }

    public function testValidTokenWithSfsNotListedIsNotSpam(): void
    {
        $requestsMade = 0;
        $httpClient = new MockHttpClient(function (string $method, string $url) use (&$requestsMade): MockResponse {
            ++$requestsMade;

            self::assertSame('GET', $method);
            self::assertStringStartsWith('https://api.stopforumspam.org/api', $url);

            return new MockResponse(json_encode([
                'email' => ['appears' => 0, 'confidence' => 0.0],
            ]) ?: '');
        });

        $spamGuard = new RegistrationSpamGuard($httpClient, new NullLogger(), self::KERNEL_SECRET);
        $token = $this->validToken();

        self::assertFalse($spamGuard->isSpam(null, $token, 'someone@example.com'));
        self::assertSame(1, $requestsMade);
    }

    public function testValidTokenWithSfsListedAboveThresholdIsSpam(): void
    {
        $mockResponse = new MockResponse(json_encode([
            'email' => ['appears' => 1, 'confidence' => 90.0],
        ]) ?: '');

        $httpClient = new MockHttpClient($mockResponse);
        $spamGuard = new RegistrationSpamGuard($httpClient, new NullLogger(), self::KERNEL_SECRET);

        self::assertTrue($spamGuard->isSpam(null, $this->validToken(), 'spammer@example.com'));
    }

    public function testValidTokenWithSfsListedBelowThresholdIsNotSpam(): void
    {
        $mockResponse = new MockResponse(json_encode([
            'email' => ['appears' => 1, 'confidence' => 50.0],
        ]) ?: '');

        $httpClient = new MockHttpClient($mockResponse);
        $spamGuard = new RegistrationSpamGuard($httpClient, new NullLogger(), self::KERNEL_SECRET);

        self::assertFalse($spamGuard->isSpam(null, $this->validToken(), 'someone@example.com'));
    }

    public function testSfsTimeoutFailsOpen(): void
    {
        $httpClient = new MockHttpClient(function (): MockResponse {
            throw new TransportException('Connection timed out');
        });

        $spamGuard = new RegistrationSpamGuard($httpClient, new NullLogger(), self::KERNEL_SECRET);

        self::assertFalse($spamGuard->isSpam(null, $this->validToken(), 'someone@example.com'));
    }

    private function validToken(): string
    {
        $timestamp = time() - 10;

        return sprintf('%d.%s', $timestamp, hash_hmac('sha256', (string) $timestamp, self::KERNEL_SECRET));
    }
}
