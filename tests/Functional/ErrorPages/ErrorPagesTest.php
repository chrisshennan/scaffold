<?php

declare(strict_types=1);

namespace App\Tests\Functional\ErrorPages;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;

/**
 * Renders the template Symfony's error renderer looks up when debug is off.
 */
#[CoversNothing]
final class ErrorPagesTest extends KernelTestCase
{
    #[DataProvider('statuses')]
    public function testErrorPageRenders(int $status, string $heading): void
    {
        $html = self::getContainer()->get(Environment::class)->render('@Twig/Exception/error.html.twig', [
            'status_code' => $status,
            'status_text' => 'unused',
        ]);

        self::assertStringContainsString($heading, $html);
        self::assertStringContainsString('noindex', $html);
    }

    /**
     * @return iterable<array{int, string}>
     */
    public static function statuses(): iterable
    {
        yield [403, 'Access denied'];
        yield [404, 'Page not found'];
        yield [500, 'Something went wrong'];
    }
}
