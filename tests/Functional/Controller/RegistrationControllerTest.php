<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversTrait;
use Scaffold\CoreBundle\Controller\RegistrationController;
use Scaffold\CoreBundle\Controller\Trait\RegistrationThankYouTrait;
use Scaffold\CoreBundle\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;

/**
 * @internal
 */
#[CoversClass(RegistrationController::class)]
#[CoversTrait(RegistrationThankYouTrait::class)]
final class RegistrationControllerTest extends WebTestCase
{
    public function testRegisterPageLoads(): void
    {
        $client = self::createClient();

        $client->request('GET', '/register');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h3', 'Sign up');
    }

    public function testThankYouPageRedirectsToRegisterWhenAccessedDirectly(): void
    {
        $client = self::createClient();

        $client->request('GET', '/register/thank-you');

        self::assertResponseRedirects('/register');
    }

    public function testSubmittingValidRegistrationRedirectsAndSendsConfirmationEmail(): void
    {
        $client = self::createClient();

        $suffix = bin2hex(random_bytes(4));
        $emailAddress = 'new-user-'.$suffix.'@example.com';

        $crawler = $client->request('GET', '/register');
        $form = $crawler->selectButton('Sign up')->form([
            'registration_form[email]' => $emailAddress,
            'registration_form[plainPassword]' => 'valid-password',
            'registration_form[agreeTerms]' => '1',
        ]);

        // The registration form's timing token requires a few seconds between
        // page load and submission to distinguish humans from bots.
        sleep(4);

        $client->submit($form);

        self::assertResponseRedirects('/register/thank-you');
        self::assertEmailCount(1);

        $email = self::getMailerMessage();
        self::assertInstanceOf(RawMessage::class, $email);
        self::assertEmailAddressContains($email, 'To', $emailAddress);
        self::assertEmailSubjectContains($email, 'Please Confirm your Email');

        $client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h3', 'Thank you for registering!');

        $user = $this->getEntityManager()->getRepository(User::class)->findOneBy(['email' => $emailAddress]);
        self::assertNotNull($user);
        self::assertFalse($user->isVerified());
    }

    public function testSubmittingInvalidRegistrationRedisplaysFormWithErrors(): void
    {
        $client = self::createClient();

        $crawler = $client->request('GET', '/register');
        $form = $crawler->selectButton('Sign up')->form([
            'registration_form[email]' => 'not-an-email',
            'registration_form[plainPassword]' => '123',
        ]);

        $client->submit($form);

        self::assertResponseIsUnprocessable();
        self::assertSelectorTextContains('h3', 'Sign up');
        self::assertEmailCount(0);
    }

    public function testVerifyEmailWithValidSignedUrlVerifiesUserAndRedirectsToAdmin(): void
    {
        $client = self::createClient();

        $suffix = bin2hex(random_bytes(4));
        $emailAddress = 'verify-'.$suffix.'@example.com';

        $crawler = $client->request('GET', '/register');
        $form = $crawler->selectButton('Sign up')->form([
            'registration_form[email]' => $emailAddress,
            'registration_form[plainPassword]' => 'valid-password',
            'registration_form[agreeTerms]' => '1',
        ]);

        sleep(4);
        $client->submit($form);

        $email = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $email);

        preg_match('#href="([^"]*verify/email[^"]*)"#', (string) $email->getHtmlBody(), $matches);
        self::assertArrayHasKey(1, $matches, 'Verification link not found in emailed message.');
        $verifyUrl = html_entity_decode($matches[1]);

        $user = $this->getEntityManager()->getRepository(User::class)->findOneBy(['email' => $emailAddress]);
        self::assertNotNull($user);

        $client->loginUser($user);
        $client->request('GET', $verifyUrl);

        self::assertResponseRedirects('/admin');

        $entityManager = $this->getEntityManager();
        $entityManager->clear();

        $reloadedUser = $entityManager->getRepository(User::class)->findOneBy(['email' => $emailAddress]);
        self::assertNotNull($reloadedUser);
        self::assertTrue($reloadedUser->isVerified());
    }

    public function testVerifyEmailWithoutAuthenticationDeniesAccess(): void
    {
        $client = self::createClient();

        $client->request('GET', '/verify/email');

        self::assertResponseStatusCodeSame(Response::HTTP_FOUND);
    }

    private function getEntityManager(): EntityManagerInterface
    {
        return self::getContainer()->get('doctrine')->getManager();
    }
}
