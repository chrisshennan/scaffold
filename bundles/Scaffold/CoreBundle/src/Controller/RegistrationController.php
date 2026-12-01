<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Controller;

use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Scaffold\CoreBundle\Context\SiteContext;
use Scaffold\CoreBundle\Controller\Trait\RegistrationThankYouTrait;
use Scaffold\CoreBundle\Entity\AbstractUser;
use Scaffold\CoreBundle\Factory\UserFactory;
use Scaffold\CoreBundle\Form\User\RegistrationFormType;
use Scaffold\CoreBundle\Security\EmailVerifier;
use Scaffold\CoreBundle\Security\RegistrationSpamGuard;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mime\Address;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;

class RegistrationController extends AbstractController
{
    use RegistrationThankYouTrait;

    public function __construct(
        private EmailVerifier $emailVerifier,
        private UserFactory $userFactory,
        private RegistrationSpamGuard $spamGuard,
        private SiteContext $siteContext,
    ) {
    }

    #[Route('/register', name: 'app_register')]
    public function register(Request $request, UserPasswordHasherInterface $userPasswordHasher, EntityManagerInterface $entityManager): Response
    {
        $user = $this->userFactory->create();
        $user->setFirstName('');
        $user->setSurname('');

        // These 2 lines shouldn't be necessary
        $user->setCreatedAt(new DateTime());
        $user->setUpdatedAt(new DateTime());

        $form = $this->createForm(RegistrationFormType::class, $user, [
            'form_token' => $this->spamGuard->createFormToken(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string|null $honeypot */
            $honeypot = $form->get('website')->getData();
            /** @var string|null $formToken */
            $formToken = $form->get('formToken')->getData();

            if ($this->spamGuard->isSpam($honeypot, $formToken, (string) $user->getEmail())) {
                $request->getSession()->set('_scaffold_registration_complete', '24 hours');

                return $this->redirectToRoute('scaffold_register_thank_you');
            }

            /** @var string $plainPassword */
            $plainPassword = $form->get('plainPassword')->getData();

            // encode the plain password
            $user->setPassword($userPasswordHasher->hashPassword($user, $plainPassword));

            $entityManager->persist($user);
            $entityManager->flush();

            // generate a signed url and email it to the user
            $this->emailVerifier->sendEmailConfirmation('app_verify_email', $user,
                (new TemplatedEmail())
                    ->from(new Address($this->siteContext->site->contactEmail, $this->siteContext->site->name))
                    ->to((string) $user->getEmail())
                    ->subject('Please Confirm your Email')
                    ->htmlTemplate('@ScaffoldCore/registration/confirmation_email.html.twig')
                    ->textTemplate('@ScaffoldCore/registration/confirmation_email.txt.twig')
                    ->context([
                        'firstName' => $user->getFirstName(),
                    ])
            );

            $request->getSession()->set('_scaffold_registration_complete', '24 hours');

            return $this->redirectToRoute('scaffold_register_thank_you');
        }

        return $this->render('@ScaffoldCore/registration/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }

    #[Route('/verify/email', name: 'app_verify_email')]
    public function verifyUserEmail(Request $request, TranslatorInterface $translator): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        // validate email confirmation link, sets User::isVerified=true and persists
        try {
            $user = $this->getUser();
            if (!$user instanceof AbstractUser) {
                throw $this->createAccessDeniedException();
            }

            $this->emailVerifier->handleEmailConfirmation($request, $user);
        } catch (VerifyEmailExceptionInterface $exception) {
            $this->addFlash('verify_email_error', $translator->trans($exception->getReason(), [], 'VerifyEmailBundle'));

            return $this->redirectToRoute('app_register');
        }

        // @TODO Change the redirect on success and handle or remove the flash message in your templates
        $this->addFlash('success', 'Your email address has been verified.');

        return $this->redirectToRoute('admin');
    }
}
