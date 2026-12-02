<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\DataFixtures;

use DateTimeImmutable;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Scaffold\CoreBundle\Entity\Subscription;
use Scaffold\CoreBundle\Entity\User;
use Scaffold\CoreBundle\Enum\WorkspaceSubscriptionStatus;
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

            // The first demo workspace gets an active subscription so local development skips the payment flow.
            if ($i === 1) {
                $subscription = new Subscription();
                $subscription->setProvider('lemon_squeezy');
                $subscription->setSubscriptionStatus(WorkspaceSubscriptionStatus::ACTIVE);
                $subscription->setSubscriptionIdentifier('fixture-subscription-1');
                $subscription->setActivatedAt(new DateTimeImmutable());
                $workspace->addSubscription($subscription);

                $manager->persist($subscription);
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
