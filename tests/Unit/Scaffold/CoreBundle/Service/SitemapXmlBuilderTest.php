<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\Service;

use DateTimeImmutable;
use DOMDocument;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Scaffold\CoreBundle\DTO\SitemapUrl;
use Scaffold\CoreBundle\Service\SitemapXmlBuilder;

/**
 * @internal
 */
#[CoversClass(SitemapXmlBuilder::class)]
final class SitemapXmlBuilderTest extends TestCase
{
    public function testBuildIncludesLocAndLastmodWhenPresent(): void
    {
        $builder = new SitemapXmlBuilder();

        $xml = $builder->build([
            new SitemapUrl('https://example.com/blog/post', new DateTimeImmutable('2026-01-15')),
        ]);

        self::assertStringContainsString('<loc>https://example.com/blog/post</loc>', $xml);
        self::assertStringContainsString('<lastmod>2026-01-15</lastmod>', $xml);
    }

    public function testBuildOmitsLastmodWhenAbsent(): void
    {
        $builder = new SitemapXmlBuilder();

        $xml = $builder->build([
            new SitemapUrl('https://example.com/terms'),
        ]);

        self::assertStringContainsString('<loc>https://example.com/terms</loc>', $xml);
        self::assertStringNotContainsString('<lastmod>', $xml);
    }

    public function testBuildProducesUrlsetWithSitemapNamespace(): void
    {
        $builder = new SitemapXmlBuilder();

        $xml = $builder->build([new SitemapUrl('https://example.com/')]);

        $document = new DOMDocument();
        $document->loadXML($xml);

        $documentElement = $document->documentElement;
        self::assertNotNull($documentElement);
        self::assertSame('urlset', $documentElement->localName);
        self::assertSame('http://www.sitemaps.org/schemas/sitemap/0.9', $documentElement->namespaceURI);
    }

    public function testBuildEscapesSpecialCharactersInUrls(): void
    {
        $builder = new SitemapXmlBuilder();

        $xml = $builder->build([
            new SitemapUrl('https://example.com/?a=1&b=2'),
        ]);

        $document = new DOMDocument();
        $document->loadXML($xml);

        $locNodes = $document->getElementsByTagName('loc');
        self::assertSame(1, $locNodes->length);
        self::assertSame('https://example.com/?a=1&b=2', $locNodes->item(0)?->nodeValue);
    }

    public function testBuildWithEmptyUrlsProducesValidEmptyUrlset(): void
    {
        $builder = new SitemapXmlBuilder();

        $xml = $builder->build([]);

        $document = new DOMDocument();
        self::assertTrue($document->loadXML($xml));

        $documentElement = $document->documentElement;
        self::assertNotNull($documentElement);
        self::assertSame('urlset', $documentElement->localName);
        self::assertSame(0, $document->getElementsByTagName('url')->length);
    }
}
