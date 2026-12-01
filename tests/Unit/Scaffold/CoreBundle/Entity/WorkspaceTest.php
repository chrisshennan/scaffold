<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\Entity;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Scaffold\CoreBundle\Entity\User;
use Scaffold\CoreBundle\Entity\Workspace;

/**
 * @internal
 */
#[CoversClass(Workspace::class)]
class WorkspaceTest extends TestCase
{
    public function testAccessors(): void
    {
        $workspace = new Workspace();

        $name = "Chris's Workspace";
        self::assertSame($name, $workspace->setName($name)->getName());
        self::assertSame($name, (string) $workspace);
    }

    public function testUsers(): void
    {
        $workspace = new Workspace();
        $user = new User();

        self::assertCount(0, $workspace->getUsers());
        self::assertCount(0, $user->getWorkspaces());

        $workspace->addUser($user);
        self::assertCount(1, $workspace->getUsers());
        self::assertCount(1, $user->getWorkspaces());

        $workspace->removeUser($user);
        self::assertCount(0, $workspace->getUsers());
        self::assertCount(0, $user->getWorkspaces());
    }
}
