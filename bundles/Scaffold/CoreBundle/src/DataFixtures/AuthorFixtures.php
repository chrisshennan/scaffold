<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;
use Scaffold\CoreBundle\Factory\AuthorFactory;

class AuthorFixtures extends Fixture implements FixtureGroupInterface
{
    public function __construct(private readonly AuthorFactory $authorFactory)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $author = $this->authorFactory->create();
        $author
            ->setName('Build With Scaffold')
            ->setEmail('scaffold@email.address')
            ->setWebsite('https://buildwithscaffold.com')
            ->setBiography('Build your next project with Scaffold.  A Symfony and Tailwind CSS boilerplate by Chris Shennan')
            ->setJobTitle('A Symfony and Tailwind CSS boilerplate by Chris Shennan')
        ;

        $this->addReference('author_1', $author);

        $manager->persist($author);
        $manager->flush();
    }

    public static function getGroups(): array
    {
        return ['demo'];
    }
}
