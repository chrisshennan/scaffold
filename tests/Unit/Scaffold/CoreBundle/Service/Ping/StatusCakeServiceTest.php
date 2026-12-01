<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\Service\Ping;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Scaffold\CoreBundle\Service\Ping\StatusCakeService;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * @internal
 */
#[CoversClass(StatusCakeService::class)]
final class StatusCakeServiceTest extends TestCase
{
    private MockObject&HttpClientInterface $httpClient;
    private MockObject&LoggerInterface $logger;

    protected function setUp(): void
    {
        $this->httpClient = $this->createMock(HttpClientInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);
    }

    public function testSupportsStatusCakeUrls(): void
    {
        self::assertTrue($this->makeService()->supports('https://push.statuscake.com/?PK=xxx'));
    }

    public function testDoesNotSupportOtherUrls(): void
    {
        self::assertFalse($this->makeService()->supports('https://hc-ping.com/abc-123'));
        self::assertFalse($this->makeService()->supports('https://example.com/ping'));
    }

    public function testPingMakesGetRequest(): void
    {
        $url = 'https://push.statuscake.com/?PK=xxx&TestID=123&time=0';

        $response = $this->createStub(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(200);

        $this->httpClient->expects(self::once())
            ->method('request')
            ->with('GET', $url)
            ->willReturn($response);

        $this->logger->expects(self::never())->method('error');

        $this->makeService()->ping($url);
    }

    public function testPingLogsErrorOnFailure(): void
    {
        $url = 'https://push.statuscake.com/?PK=xxx&TestID=123&time=0';

        $this->httpClient->method('request')->willThrowException(new RuntimeException('Connection failed'));

        $this->logger->expects(self::once())->method('error')->with('StatusCake ping failed', self::anything());

        $this->makeService()->ping($url);
    }

    private function makeService(): StatusCakeService
    {
        return new StatusCakeService($this->httpClient, $this->logger);
    }
}
