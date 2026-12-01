<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\Entity;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Scaffold\CoreBundle\Entity\Author;
use Scaffold\CoreBundle\Entity\BlogContent;

/**
 * @internal
 */
#[CoversClass(Author::class)]
class AuthorTest extends TestCase
{
    public function testAccessors(): void
    {
        $author = new Author();

        $name = 'Build With Scaffold';
        self::assertSame($name, $author->setName($name)->getName());

        $biography = '... biography ...';
        self::assertSame($biography, $author->setBiography($biography)->getBiography());

        $email = 'scaffold@email.address';
        self::assertSame($email, $author->setEmail($email)->getEmail());

        $jobTitle = 'A Symfony and Tailwind CSS boilerplate';
        self::assertSame($jobTitle, $author->setJobTitle($jobTitle)->getJobTitle());

        $website = 'https://buildwithscaffold.com';
        self::assertSame($website, $author->setWebsite($website)->getWebsite());

        self::assertSame($name.' ('.$email.')', (string) $author);
    }

    public function testBlogPosts(): void
    {
        $author = new Author();
        $blogPost = new BlogContent();

        self::assertCount(0, $author->getBlogPosts());

        $author->addBlogPost($blogPost);
        self::assertCount(1, $author->getBlogPosts());
        self::assertSame($author, $blogPost->getAuthor());

        $author->removeBlogPost($blogPost);
        self::assertCount(0, $author->getBlogPosts());
    }
}
