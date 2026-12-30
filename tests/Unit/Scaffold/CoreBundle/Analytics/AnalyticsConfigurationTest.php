<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\Analytics;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Scaffold\CoreBundle\Analytics\AnalyticsConfiguration;

/**
 * @internal
 */
#[CoversClass(AnalyticsConfiguration::class)]
final class AnalyticsConfigurationTest extends TestCase
{
    /**
     * @return iterable<string, array{?string}>
     */
    public static function emptyDomains(): iterable
    {
        yield 'unset env var (default:: gives null)' => [null];
        yield 'empty' => [''];
        yield 'whitespace' => ['  '];
    }

    #[DataProvider('emptyDomains')]
    public function testPlausibleIsOffWithoutADomain(?string $domain): void
    {
        $config = new AnalyticsConfiguration($domain);

        self::assertFalse($config->isPlausibleEnabled());
        self::assertSame('', $config->plausibleDomain);
    }

    public function testPlausibleIsOnWithADomain(): void
    {
        $config = new AnalyticsConfiguration(' example.com ', 'https://stats.example.com/js/script.js');

        self::assertTrue($config->isPlausibleEnabled());
        self::assertSame('example.com', $config->plausibleDomain);
        self::assertSame('https://stats.example.com/js/script.js', $config->plausibleScriptSrc);
    }

    public function testDefaultScriptTracksTaggedEventsAndOutboundLinks(): void
    {
        self::assertSame('https://plausible.io/js/script.tagged-events.outbound-links.js', (new AnalyticsConfiguration('example.com'))->plausibleScriptSrc);
    }
}
