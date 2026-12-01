<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use DateTime;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use Scaffold\CoreBundle\Controller\MyAccountController;
use Scaffold\CoreBundle\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * @internal
 */
#[CoversClass(MyAccountController::class)]
final class MyAccountControllerTest extends WebTestCase
{
    public function testMyAccountPageLoadsForLoggedInUser(): void
    {
        $client = self::createClient();
        $user = $this->createUser();
        $client->loginUser($user);

        $client->request('GET', '/my-account');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Your details');
    }

    public function testUnauthenticatedAccessRedirectsToLogin(): void
    {
        $client = self::createClient();

        $client->request('GET', '/my-account');

        self::assertResponseRedirects('/admin/login');
    }

    public function testUpdatingNameOnlySavesImmediately(): void
    {
        $client = self::createClient();
        $user = $this->createUser();
        $client->loginUser($user);

        $crawler = $client->request('GET', '/my-account');
        $form = $crawler->selectButton('Save changes')->form([
            'my_account_form[firstName]' => 'Updated',
            'my_account_form[surname]' => 'Name',
            'my_account_form[email]' => $user->getEmail(),
        ]);

        $client->submit($form);

        self::assertResponseRedirects('/my-account');
        self::assertEmailCount(0);

        $reloadedUser = $this->reloadUser($user);

        self::assertSame('Updated', $reloadedUser->getFirstName());
        self::assertSame('Name', $reloadedUser->getSurname());
    }

    public function testChangingEmailSendsConfirmationAndDoesNotChangeEmailImmediately(): void
    {
        $client = self::createClient();
        $user = $this->createUser();
        $client->loginUser($user);

        $originalEmail = $user->getEmail();
        $newEmail = 'new-'.bin2hex(random_bytes(4)).'@example.com';

        $crawler = $client->request('GET', '/my-account');
        $form = $crawler->selectButton('Save changes')->form([
            'my_account_form[firstName]' => $user->getFirstName(),
            'my_account_form[surname]' => $user->getSurname(),
            'my_account_form[email]' => $newEmail,
        ]);

        $client->submit($form);

        self::assertResponseRedirects('/my-account');
        self::assertEmailCount(1);

        $email = self::getMailerMessage();
        self::assertInstanceOf(RawMessage::class, $email);
        self::assertEmailAddressContains($email, 'To', $newEmail);
        self::assertEmailSubjectContains($email, 'Confirm your new email address');

        $reloadedUser = $this->reloadUser($user);

        self::assertSame($originalEmail, $reloadedUser->getEmail());
        self::assertSame($newEmail, $reloadedUser->getPendingEmail());
    }

    public function testClickingTheEmailedConfirmationLinkEndToEndUpdatesEmail(): void
    {
        $client = self::createClient();
        $user = $this->createUser();
        $client->loginUser($user);

        $newEmail = 'new-e2e-'.bin2hex(random_bytes(4)).'@example.com';

        $crawler = $client->request('GET', '/my-account');
        $form = $crawler->selectButton('Save changes')->form([
            'my_account_form[firstName]' => $user->getFirstName(),
            'my_account_form[surname]' => $user->getSurname(),
            'my_account_form[email]' => $newEmail,
        ]);

        $client->submit($form);

        $email = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $email);

        preg_match('#/my-account/confirm-email\?token=([^"\s]+)#', (string) $email->getHtmlBody(), $matches);
        self::assertArrayHasKey(1, $matches, 'Confirmation link with token not found in emailed message.');
        $token = $matches[1];

        $client->request('GET', '/my-account/confirm-email?token='.$token);

        self::assertResponseRedirects('/my-account');

        $reloadedUser = $this->reloadUser($user);
        self::assertSame($newEmail, $reloadedUser->getEmail());
        self::assertNull($reloadedUser->getPendingEmail());
    }

    public function testConfirmingEmailChangeWithInvalidTokenReturnsNotFound(): void
    {
        $client = self::createClient();
        $user = $this->createUser();
        $client->loginUser($user);

        $user->setPendingEmail('someone-'.bin2hex(random_bytes(4)).'@example.com');
        $user->setEmailChangeRequestedAt(new DateTimeImmutable());
        $this->getEntityManager()->flush();

        $client->request('GET', '/my-account/confirm-email?token=not-a-real-token');

        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testConfirmingEmailChangeWithExpiredTokenReturnsNotFound(): void
    {
        $client = self::createClient();
        $user = $this->createUser();
        $client->loginUser($user);

        $newEmail = 'expired-'.bin2hex(random_bytes(4)).'@example.com';
        $user->setPendingEmail($newEmail);
        $user->setEmailChangeRequestedAt(new DateTimeImmutable('-25 hours'));
        $token = $user->getEmailChangeToken()->toRfc4122();
        $this->getEntityManager()->flush();

        $client->request('GET', '/my-account/confirm-email?token='.$token);

        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testChangingPasswordWithCorrectCurrentPasswordSucceeds(): void
    {
        $client = self::createClient();
        $currentPassword = 'current-valid-password';
        $user = $this->createUser($currentPassword);
        $client->loginUser($user);

        $crawler = $client->request('GET', '/my-account');
        $form = $crawler->selectButton('Change password')->form([
            'change_password_form[currentPassword]' => $currentPassword,
            'change_password_form[newPassword]' => 'a-brand-new-password',
        ]);

        $client->submit($form);

        self::assertResponseRedirects('/my-account');

        $reloadedUser = $this->reloadUser($user);

        $passwordHasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertTrue($passwordHasher->isPasswordValid($reloadedUser, 'a-brand-new-password'));
    }

    public function testChangingPasswordWithIncorrectCurrentPasswordRedisplaysFormWithError(): void
    {
        $client = self::createClient();
        $currentPassword = 'current-valid-password';
        $user = $this->createUser($currentPassword);
        $client->loginUser($user);

        $crawler = $client->request('GET', '/my-account');
        $form = $crawler->selectButton('Change password')->form([
            'change_password_form[currentPassword]' => 'totally-wrong-password',
            'change_password_form[newPassword]' => 'a-brand-new-password',
        ]);

        $client->submit($form);

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertSelectorTextContains('body', 'Your current password is incorrect.');

        $reloadedUser = $this->reloadUser($user);

        $passwordHasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertTrue($passwordHasher->isPasswordValid($reloadedUser, $currentPassword));
    }

    private function createUser(string $plainPassword = 'irrelevant-password'): User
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
        $user->setPassword($passwordHasher->hashPassword($user, $plainPassword));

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
