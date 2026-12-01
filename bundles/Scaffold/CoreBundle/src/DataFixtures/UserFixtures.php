<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;
use Generator;
use Scaffold\CoreBundle\Factory\UserFactory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserFixtures extends Fixture implements FixtureGroupInterface
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly UserFactory $userFactory,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        foreach ($this->getUserDetails() as $index => $details) {
            $user = $this->userFactory->create();
            $user->setEmail($details['email']);
            $user->setFirstName($details['firstName']);
            $user->setSurname($details['surname']);
            $user->setRoles($details['roles']);

            $hashedPassword = $this->passwordHasher->hashPassword($user, $details['password']);
            $user->setPassword($hashedPassword);

            $manager->persist($user);
            $this->addReference('scaffold_user_'.$index + 1, $user);
        }

        $manager->flush();
    }

    private function getUserDetails(): Generator
    {
        yield [
            'email' => 'site.admin@email.address',
            'firstName' => 'Site',
            'surname' => 'Admin',
            'roles' => [
                'ROLE_SITE_ADMIN',
            ],
            'password' => 'password',
        ];

        yield [
            'email' => 'workspace.admin@email.address',
            'firstName' => 'Workspace',
            'surname' => 'Admin',
            'roles' => [
                'ROLE_WORKSPACE_ADMIN',
            ],
            'password' => 'password',
        ];

        yield [
            'email' => 'user@email.address',
            'firstName' => 'Standard',
            'surname' => 'User',
            'roles' => [
                'ROLE_USER',
            ],
            'password' => 'password',
        ];
    }

    public static function getGroups(): array
    {
        return ['demo'];
    }
}
