<?php

declare(strict_types=1);

namespace App\Tests\Unit\Architecture;

use FilesystemIterator;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

use function dirname;
use function file_get_contents;
use function preg_match;
use function realpath;
use function sprintf;

/**
 * Enforces scaffold/0007: tests rely on DAMA rollback, never on Foundry's ResetDatabase,
 * which deadlocks against DAMA's static connection.
 *
 * @internal
 */
#[CoversNothing]
final class NoResetDatabaseTest extends TestCase
{
    public function testNoTestUsesFoundryResetDatabase(): void
    {
        $testsDir = dirname(__DIR__, 2);
        $self = realpath(__FILE__);
        $offenders = [];

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($testsDir, FilesystemIterator::SKIP_DOTS),
        );

        foreach ($files as $file) {
            if ($file->getExtension() !== 'php' || realpath($file->getPathname()) === $self) {
                continue;
            }

            if (preg_match('/\bResetDatabase\b/', (string) file_get_contents($file->getPathname())) === 1) {
                $offenders[] = $file->getPathname();
            }
        }

        self::assertSame(
            [],
            $offenders,
            sprintf('Tests must not use Foundry\'s ResetDatabase (see docs/decisions/scaffold/0007). Found in: %s', implode(', ', $offenders)),
        );
    }
}
