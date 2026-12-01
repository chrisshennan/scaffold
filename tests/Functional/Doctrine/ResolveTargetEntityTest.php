<?php

declare(strict_types=1);

namespace App\Tests\Functional\Doctrine;

use App\Entity\Workspace;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Group;
use Scaffold\CoreBundle\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * @internal
 *
 * Confirms that Doctrine's `resolve_target_entities` wiring (registered in
 * ScaffoldCoreExtension::prepend()) correctly resolves `AbstractUser`/`AbstractWorkspace`
 * relations to the configured concrete classes, round-tripping through real
 * Doctrine metadata rather than just the in-memory PHP object graph
 */
#[CoversNothing]
#[Group('resolve-target-entity')]
class ResolveTargetEntityTest extends KernelTestCase
{
    public function testUserWorkspaceRelationPersistsAcrossResolveTargetEntities(): void
    {
        $kernel = self::bootKernel();

        /** @var EntityManagerInterface $entityManager */
        $entityManager = $kernel->getContainer()->get('doctrine')->getManager();

        $user = new User();
        $user
            ->setEmail('resolve-target-entity@email.address')
            ->setFirstName('Resolve')
            ->setSurname('Target')
            ->setPassword('not-a-real-hash')
        ;

        $workspace = new Workspace();
        $workspace->setName('Resolve Target Entity Workspace');
        $workspace->addUser($user);

        $entityManager->persist($user);
        $entityManager->persist($workspace);
        $entityManager->flush();

        $userId = $user->getId();
        $workspaceId = $workspace->getId();

        $entityManager->clear();

        $refetchedUser = $entityManager->find(User::class, $userId);
        $refetchedWorkspace = $entityManager->find(Workspace::class, $workspaceId);

        self::assertNotNull($refetchedUser);
        self::assertNotNull($refetchedWorkspace);
        self::assertCount(1, $refetchedUser->getWorkspaces());
        self::assertTrue($refetchedUser->getWorkspaces()->first()->getId()->equals($workspaceId));
        self::assertCount(1, $refetchedWorkspace->getUsers());
        self::assertTrue($refetchedWorkspace->getUsers()->first()->getId()->equals($userId));
    }
}
