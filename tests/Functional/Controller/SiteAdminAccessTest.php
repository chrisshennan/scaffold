<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Application admin lives under /site-admin; anonymous users must be sent to the (workspace) login.
 *
 * @internal
 */
#[CoversNothing]
final class SiteAdminAccessTest extends WebTestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function protectedPaths(): iterable
    {
        yield 'dashboard' => ['GET', '/site-admin'];
        yield 'blog index' => ['GET', '/site-admin/blog/'];
        yield 'author index' => ['GET', '/site-admin/author/'];
        yield 'markdown preview' => ['POST', '/site-admin/markdown-textarea/preview'];
        yield 'markdown image upload' => ['POST', '/site-admin/markdown-textarea/image/upload'];
    }

    #[DataProvider('protectedPaths')]
    public function testAnonymousIsRedirectedToLogin(string $method, string $path): void
    {
        $client = self::createClient();

        $client->request($method, $path);

        self::assertResponseRedirects('http://localhost/admin/login');
    }

    public function testOldSitePrefixNoLongerExists(): void
    {
        $client = self::createClient();

        $client->request('GET', '/site/admin');

        self::assertResponseStatusCodeSame(404);
    }
}
