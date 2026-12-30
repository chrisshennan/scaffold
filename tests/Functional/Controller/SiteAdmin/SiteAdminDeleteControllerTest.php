<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller\SiteAdmin;

use App\Factory\AuthorFactory;
use App\Factory\BlogContentFactory;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use Scaffold\CoreBundle\Controller\Site\Admin\AuthorController;
use Scaffold\CoreBundle\Controller\Site\Admin\BlogContentController;
use Scaffold\CoreBundle\Entity\Author;
use Scaffold\CoreBundle\Entity\BlogContent;
use Scaffold\CoreBundle\Entity\User;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Zenstruck\Foundry\Test\Factories;

use function strlen;

/**
 * @internal
 */
#[CoversClass(AuthorController::class)]
#[CoversClass(BlogContentController::class)]
final class SiteAdminDeleteControllerTest extends WebTestCase
{
    use Factories;

    public function testAuthorDeleteWithValidTokenRemovesAuthor(): void
    {
        $client = $this->createSiteAdminClient();
        $author = AuthorFactory::createOne();
        $id = $author->getId()->toRfc4122();

        $token = $this->extractDeleteToken($client, '/site-admin/author/'.$id.'/edit');
        $client->request('POST', '/site-admin/author/'.$id, ['_token' => $token]);

        self::assertResponseRedirects('/site-admin/author/');
        self::assertNull($this->getEntityManager()->getRepository(Author::class)->find($id));
    }

    public function testAuthorDeleteWithArrayTokenDoesNotErrorOrDelete(): void
    {
        $client = $this->createSiteAdminClient();
        $author = AuthorFactory::createOne();
        $id = $author->getId()->toRfc4122();

        $client->request('POST', '/site-admin/author/'.$id, ['_token' => ['x']]);

        self::assertLessThan(500, $client->getResponse()->getStatusCode());
        self::assertNotNull($this->getEntityManager()->getRepository(Author::class)->find($id));
    }

    public function testBlogDeleteWithValidTokenRemovesPost(): void
    {
        $client = $this->createSiteAdminClient();
        $post = BlogContentFactory::createOne(['author' => AuthorFactory::new()]);
        $id = $post->getId()->toRfc4122();

        $token = $this->extractDeleteToken($client, '/site-admin/blog/'.$id.'/edit');
        $client->request('POST', '/site-admin/blog/'.$id, ['_token' => $token]);

        self::assertResponseRedirects('/site-admin/blog/');
        self::assertNull($this->getEntityManager()->getRepository(BlogContent::class)->find($id));
    }

    public function testBlogDeleteWithArrayTokenDoesNotErrorOrDelete(): void
    {
        $client = $this->createSiteAdminClient();
        $post = BlogContentFactory::createOne(['author' => AuthorFactory::new()]);
        $id = $post->getId()->toRfc4122();

        $client->request('POST', '/site-admin/blog/'.$id, ['_token' => ['x']]);

        self::assertLessThan(500, $client->getResponse()->getStatusCode());
        self::assertNotNull($this->getEntityManager()->getRepository(BlogContent::class)->find($id));
    }

    private function createSiteAdminClient(): KernelBrowser
    {
        $client = self::createClient();
        $passwordHasher = self::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setEmail('site-admin-'.bin2hex(random_bytes(4)).'@example.com');
        $user->setFirstName('Site');
        $user->setSurname('Admin');
        $user->setRoles(['ROLE_SITE_ADMIN']);
        $user->setIsVerified(true);
        $user->setCreatedAt(new DateTime());
        $user->setUpdatedAt(new DateTime());
        $user->setPassword($passwordHasher->hashPassword($user, 'irrelevant-password'));

        $entityManager = $this->getEntityManager();
        $entityManager->persist($user);
        $entityManager->flush();

        $client->loginUser($user);

        return $client;
    }

    private function extractDeleteToken(KernelBrowser $client, string $editPath): string
    {
        $crawler = $client->request('GET', $editPath);
        self::assertResponseIsSuccessful();

        // The edit form has its own CSRF field; take the one from the delete form (action = the item URL, no /edit).
        $deleteAction = substr($editPath, 0, -strlen('/edit'));

        return (string) $crawler->filter('form[action="'.$deleteAction.'"] input[name="_token"]')->attr('value');
    }

    private function getEntityManager(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }
}
