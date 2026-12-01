<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use PHPUnit\Framework\Attributes\CoversClass;
use Scaffold\CoreBundle\Controller\SitemapController;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * @internal
 */
#[CoversClass(SitemapController::class)]
final class SitemapControllerTest extends WebTestCase
{
    public function testSitemapIsServedAsGzippedXml(): void
    {
        $client = self::createClient();
        self::getContainer()->get('cache.app')->clear();

        $client->request('GET', '/sitemap.xml.gz');

        self::assertResponseIsSuccessful();
        self::assertSame('application/gzip', $client->getResponse()->headers->get('Content-Type'));

        $xml = gzdecode((string) $client->getResponse()->getContent());
        self::assertNotFalse($xml);
        self::assertStringContainsString('<urlset', $xml);
    }
}
