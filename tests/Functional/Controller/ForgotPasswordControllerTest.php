<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use DateTime;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use Scaffold\CoreBundle\Controller\ForgotPasswordController;
use Scaffold\CoreBundle\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * @internal
 */
#[CoversClass(ForgotPasswordController::class)]
final class ForgotPasswordControllerTest extends WebTestCase
{
    public function testForgotPasswordFormLoads(): void
    {
        $client = self::createClient();

        $client->request('GET', '/forgot-password');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Forgot password?');
    }

    public function testRequestingResetForKnownUserSendsEmail(): void
    {
        $client = self::createClient();
        $user = $this->createUser();

        $crawler = $client->request('GET', '/forgot-password');
        $form = $crawler->selectButton('Send reset link')->form([
            'forgot_password_request_form[email]' => $user->getEmail(),
        ]);
        $client->submit($form);

        self::assertResponseRedirects('/forgot-password/sent');
        self::assertEmailCount(1);

        $email = self::getMailerMessage();
        self::assertInstanceOf(RawMessage::class, $email);
        self::assertEmailAddressContains($email, 'To', $user->getEmail());
        self::assertEmailSubjectContains($email, 'Reset your password');

        $client->followRedirect();
        self::assertSelectorTextContains('h3', 'Check your email');
    }

    public function testRequestingResetForUnknownEmailDoesNotSendEmail(): void
    {
        $client = self::createClient();

        $crawler = $client->request('GET', '/forgot-password');
        $form = $crawler->selectButton('Send reset link')->form([
            'forgot_password_request_form[email]' => 'nobody-'.bin2hex(random_bytes(4)).'@example.com',
        ]);
        $client->submit($form);

        self::assertResponseRedirects('/forgot-password/sent');
        self::assertEmailCount(0);
    }

    public function testEndToEndResetLinkAllowsLoginWithNewPassword(): void
    {
        $client = self::createClient();
        $user = $this->createUser();

        $crawler = $client->request('GET', '/forgot-password');
        $form = $crawler->selectButton('Send reset link')->form([
            'forgot_password_request_form[email]' => $user->getEmail(),
        ]);
        $client->submit($form);

        $email = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $email);

        preg_match('#/reset-password\?token=([^"\s]+)#', (string) $email->getHtmlBody(), $matches);
        self::assertArrayHasKey(1, $matches, 'Reset link with token not found in emailed message.');
        $token = $matches[1];

        $resetCrawler = $client->request('GET', '/reset-password?token='.$token);
        $resetForm = $resetCrawler->selectButton('Set new password')->form([
            'reset_password_form[newPassword]' => 'a-brand-new-password',
        ]);
        $client->submit($resetForm);

        self::assertResponseRedirects('/admin/login');

        $reloadedUser = $this->reloadUser($user);

        $passwordHasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertTrue($passwordHasher->isPasswordValid($reloadedUser, 'a-brand-new-password'));

        // token is single-use: revisiting the same link now 404s
        $client->request('GET', '/reset-password?token='.$token);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testResetWithInvalidTokenReturnsNotFound(): void
    {
        $client = self::createClient();

        $client->request('GET', '/reset-password?token=not-a-real-token');

        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testResetWithExpiredTokenReturnsNotFound(): void
    {
        $client = self::createClient();
        $user = $this->createUser();

        $user->setResetPasswordRequestedAt(new DateTimeImmutable('-2 hours'));
        $token = $user->getResetPasswordToken()->toRfc4122();

        $this->getEntityManager()->flush();

        $client->request('GET', '/reset-password?token='.$token);

        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    private function createUser(): User
    {
        $entityManager = $this->getEntityManager();
        $passwordHasher = self::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setEmail('owner-'.bin2hex(random_bytes(4)).'@example.com');
        $user->setFirstName('Owner');
        $user->setSurname('User');
        $user->setIsVerified(true);
        $user->setCreatedAt(new DateTime());
        $user->setUpdatedAt(new DateTime());
        $user->setPassword($passwordHasher->hashPassword($user, 'original-password'));

        $entityManager->persist($user);
        $entityManager->flush();

        return $user;
    }

    private function reloadUser(User $user): User
    {
        $entityManager = $this->getEntityManager();
        $entityManager->clear();

        /** @var User $reloadedUser */
        $reloadedUser = $entityManager->getRepository(User::class)->find($user->getId());

        return $reloadedUser;
    }

    private function getEntityManager(): EntityManagerInterface
    {
        return self::getContainer()->get('doctrine')->getManager();
    }
}
