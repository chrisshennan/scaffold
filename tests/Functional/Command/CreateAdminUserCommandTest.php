<?php

declare(strict_types=1);

namespace App\Tests\Functional\Command;

use App\Command\CreateAdminUserCommand;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use Scaffold\CoreBundle\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * @internal
 */
#[CoversClass(CreateAdminUserCommand::class)]
final class CreateAdminUserCommandTest extends WebTestCase
{
    private const string ENV = 'TEST_ADMIN_PASSWORD';

    protected function tearDown(): void
    {
        putenv(self::ENV);
        parent::tearDown();
    }

    public function testCreatesAdminWhoCanLogIn(): void
    {
        $client = self::createClient();
        $email = 'admin-'.bin2hex(random_bytes(4)).'@example.com';
        putenv(self::ENV.'=correct-horse-battery');

        $tester = $this->tester();
        $exit = $tester->execute(['--email' => $email, '--password-env' => self::ENV], ['interactive' => false]);

        self::assertSame(0, $exit, $tester->getDisplay());
        $user = self::getContainer()->get(UserRepository::class)->findOneBy(['email' => $email]);
        self::assertNotNull($user);
        self::assertTrue($user->isSiteAdmin());

        $crawler = $client->request('GET', '/admin/login');
        $client->submit($crawler->selectButton('Sign in')->form(['_username' => $email, '_password' => 'correct-horse-battery']));
        $client->request('GET', '/site-admin');
        self::assertResponseIsSuccessful();
    }

    public function testInteractivePromptCreatesAdmin(): void
    {
        self::bootKernel();
        $email = 'admin-'.bin2hex(random_bytes(4)).'@example.com';

        $tester = $this->tester();
        $tester->setInputs(['correct-horse-battery', 'correct-horse-battery']);
        $exit = $tester->execute(['--email' => $email], ['interactive' => true]);

        self::assertSame(0, $exit, $tester->getDisplay());
        self::assertNotNull(self::getContainer()->get(UserRepository::class)->findOneBy(['email' => $email]));
    }

    public function testRefusesWithoutPasswordSourceWhenNonInteractive(): void
    {
        self::bootKernel();
        $email = 'admin-'.bin2hex(random_bytes(4)).'@example.com';

        $tester = $this->tester();
        $exit = $tester->execute(['--email' => $email], ['interactive' => false]);

        self::assertNotSame(0, $exit);
        self::assertNull(self::getContainer()->get(UserRepository::class)->findOneBy(['email' => $email]));
    }

    public function testRejectsShortPasswordAndInvalidEmail(): void
    {
        self::bootKernel();
        putenv(self::ENV.'=short');

        $tester = $this->tester();
        self::assertNotSame(0, $tester->execute(['--email' => 'a-'.bin2hex(random_bytes(4)).'@example.com', '--password-env' => self::ENV], ['interactive' => false]));
        self::assertNotSame(0, $tester->execute(['--email' => 'not-an-email', '--password-env' => self::ENV], ['interactive' => false]));
    }

    public function testDoesNotOverwriteExistingUserWithoutForce(): void
    {
        self::bootKernel();
        $email = 'admin-'.bin2hex(random_bytes(4)).'@example.com';
        putenv(self::ENV.'=correct-horse-battery');
        $tester = $this->tester();
        $args = ['--email' => $email, '--password-env' => self::ENV];
        self::assertSame(0, $tester->execute($args, ['interactive' => false]));
        $repository = self::getContainer()->get(UserRepository::class);
        $hash = $repository->findOneBy(['email' => $email])?->getPassword();

        putenv(self::ENV.'=another-long-password');
        self::assertNotSame(0, $tester->execute($args, ['interactive' => false]));
        self::assertStringContainsString('--force', $tester->getDisplay());
        self::getContainer()->get(EntityManagerInterface::class)->clear();
        self::assertSame($hash, $repository->findOneBy(['email' => $email])?->getPassword());

        self::assertSame(0, $tester->execute($args + ['--force' => true], ['interactive' => false]));
        self::getContainer()->get(EntityManagerInterface::class)->clear();
        self::assertNotSame($hash, $repository->findOneBy(['email' => $email])?->getPassword());
    }

    private function tester(): CommandTester
    {
        $application = new Application(self::$kernel ?? self::bootKernel());

        return new CommandTester($application->find('app:user:create-admin'));
    }
}
