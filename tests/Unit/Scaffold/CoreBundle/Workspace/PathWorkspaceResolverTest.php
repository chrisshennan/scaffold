<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\Workspace;

use App\Entity\Workspace;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Scaffold\CoreBundle\Repository\WorkspaceRepository;
use Scaffold\CoreBundle\Workspace\PathWorkspaceResolver;
use Symfony\Component\HttpFoundation\Request;

/**
 * @internal
 */
#[CoversClass(PathWorkspaceResolver::class)]
final class PathWorkspaceResolverTest extends TestCase
{
    private const string ID = '01968888-0000-7000-8000-000000000000';

    public function testResolvesTheWorkspaceInThePath(): void
    {
        $workspace = new Workspace();
        $repository = $this->createMock(WorkspaceRepository::class);
        $repository->expects(self::once())->method('find')->with(self::ID)->willReturn($workspace);

        $resolved = (new PathWorkspaceResolver($repository))->resolve(Request::create('/workspace/'.self::ID.'/admin'));

        self::assertNotNull($resolved);
        self::assertSame($workspace, $resolved->workspace);
        self::assertStringStartsWith('/workspace/', $resolved->subscribeUrl);
        self::assertStringEndsWith('/subscribe', $resolved->subscribeUrl);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function nothingToEnforce(): iterable
    {
        yield 'site admin' => ['/site-admin/blog'];
        yield 'public page' => ['/pricing'];
        yield 'subscribe flow' => ['/workspace/'.self::ID.'/subscribe'];
        yield 'encoded subscribe flow' => ['/workspace/'.self::ID.'/subscr%69be/success'];
        yield 'not a uuid' => ['/workspace/not-a-uuid/admin'];
    }

    #[DataProvider('nothingToEnforce')]
    public function testReturnsNullWhenThereIsNothingToEnforce(string $path): void
    {
        $repository = $this->createMock(WorkspaceRepository::class);
        $repository->expects(self::never())->method('find');

        self::assertNull((new PathWorkspaceResolver($repository))->resolve(Request::create($path)));
    }

    public function testReturnsNullForAnUnknownWorkspace(): void
    {
        $repository = $this->createStub(WorkspaceRepository::class);
        $repository->method('find')->willReturn(null);

        self::assertNull((new PathWorkspaceResolver($repository))->resolve(Request::create('/workspace/'.self::ID.'/admin')));
    }
}
