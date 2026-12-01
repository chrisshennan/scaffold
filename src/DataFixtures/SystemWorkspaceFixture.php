<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Workspace;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;

class SystemWorkspaceFixture extends Fixture implements FixtureGroupInterface
{
    public const string SYSTEM_WORKSPACE_NAME = 'Scaffold System Workspace';

    public static function getGroups(): array
    {
        return ['run-once'];
    }

    public function load(ObjectManager $manager): void
    {
        $workspace = new Workspace();
        $workspace->setName(self::SYSTEM_WORKSPACE_NAME);

        $manager->persist($workspace);
        $manager->flush();
    }
}
