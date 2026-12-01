<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Scaffold\CoreBundle\Entity\User;
use Scaffold\CoreBundle\Factory\WorkspaceFactory;

class WorkspaceFixtures extends Fixture implements DependentFixtureInterface, FixtureGroupInterface
{
    public function __construct(private readonly WorkspaceFactory $workspaceFactory)
    {
    }

    public function load(ObjectManager $manager): void
    {
        for ($i = 1; $i <= 2; ++$i) {
            $user = $this->getReference('scaffold_user_'.$i, User::class);

            $workspace = $this->workspaceFactory->create();
            $workspace->setName($user->getFirstName().' '.$user->getSurname().'\'s Workspace');

            if (method_exists($workspace, 'addUser')) {
                $workspace->addUser($user);
            }

            $manager->persist($workspace);

            $this->addReference('scaffold_workspace_'.$i, $workspace);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            UserFixtures::class,
        ];
    }

    public static function getGroups(): array
    {
        return ['demo'];
    }
}
