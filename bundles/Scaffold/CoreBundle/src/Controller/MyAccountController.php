<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Controller;

use DateInterval;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Scaffold\CoreBundle\Context\SiteContext;
use Scaffold\CoreBundle\Entity\AbstractUser;
use Scaffold\CoreBundle\Form\User\ChangePasswordFormType;
use Scaffold\CoreBundle\Form\User\MyAccountFormType;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\ClickableInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class MyAccountController extends AbstractController
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly SiteContext $siteContext,
    ) {
    }

    #[Route('/my-account', name: 'scaffold_my_account')]
    public function index(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $userPasswordHasher): Response
    {
        $user = $this->getUser();
        if (!$user instanceof AbstractUser) {
            throw $this->createAccessDeniedException();
        }

        $accountForm = $this->createForm(MyAccountFormType::class, $user, [
            'action' => $this->generateUrl('scaffold_my_account'),
        ]);
        $accountForm->get('email')->setData($user->getEmail());
        $accountForm->handleRequest($request);

        $saveAccountButton = $accountForm->get('saveAccount');

        $accountFormInvalid = false;
        if ($accountForm->isSubmitted() && $saveAccountButton instanceof ClickableInterface && $saveAccountButton->isClicked()) {
            if ($accountForm->isValid()) {
                /** @var string $newEmail */
                $newEmail = $accountForm->get('email')->getData();

                if ($newEmail !== $user->getEmail()) {
                    $user->setPendingEmail($newEmail);
                    $user->clearEmailChangeToken();
                    $user->getEmailChangeToken();
                    $user->setEmailChangeRequestedAt(new DateTimeImmutable());
                    $entityManager->flush();

                    $this->sendEmailChangeConfirmation($user);

                    $this->addFlash('success', sprintf('A confirmation email has been sent to %s — please click the link in that email to confirm your new address.', $newEmail));
                } else {
                    $entityManager->flush();

                    $this->addFlash('success', 'Your details have been updated.');
                }

                return $this->redirectToRoute('scaffold_my_account');
            }

            $accountFormInvalid = true;
        }

        $passwordForm = $this->createForm(ChangePasswordFormType::class, null, [
            'action' => $this->generateUrl('scaffold_my_account'),
        ]);
        $passwordForm->handleRequest($request);

        $savePasswordButton = $passwordForm->get('savePassword');

        $passwordFormInvalid = false;
        if ($passwordForm->isSubmitted() && $savePasswordButton instanceof ClickableInterface && $savePasswordButton->isClicked()) {
            if ($passwordForm->isValid()) {
                /** @var string $currentPassword */
                $currentPassword = $passwordForm->get('currentPassword')->getData();

                if (!$userPasswordHasher->isPasswordValid($user, $currentPassword)) {
                    $passwordForm->get('currentPassword')->addError(new FormError('Your current password is incorrect.'));
                    $passwordFormInvalid = true;
                } else {
                    /** @var string $newPassword */
                    $newPassword = $passwordForm->get('newPassword')->getData();
                    $user->setPassword($userPasswordHasher->hashPassword($user, $newPassword));
                    $entityManager->flush();

                    $this->addFlash('success', 'Your password has been changed.');

                    return $this->redirectToRoute('scaffold_my_account');
                }
            } else {
                $passwordFormInvalid = true;
            }
        }

        return $this->render('@ScaffoldCore/my_account/index.html.twig', [
            'accountForm' => $accountForm,
            'passwordForm' => $passwordForm,
        ], ($accountFormInvalid || $passwordFormInvalid) ? new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY) : null);
    }

    #[Route('/my-account/confirm-email', name: 'scaffold_my_account_confirm_email', methods: ['GET'])]
    public function confirmEmailChange(Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_REMEMBERED');

        $user = $this->getUser();
        if (!$user instanceof AbstractUser) {
            throw $this->createAccessDeniedException();
        }

        $token = (string) $request->query->get('token', '');
        $requestedAt = $user->getEmailChangeRequestedAt();

        if (
            !$user->hasPendingEmailChange()
            || $token === ''
            || !hash_equals($user->getEmailChangeToken()->toRfc4122(), $token)
            || !$requestedAt instanceof DateTimeImmutable
            || $requestedAt->add(new DateInterval('P1D')) < new DateTimeImmutable()
        ) {
            throw $this->createNotFoundException();
        }

        /** @var string $pendingEmail */
        $pendingEmail = $user->getPendingEmail();
        $user->setEmail($pendingEmail);
        $user->clearPendingEmailChange();
        $entityManager->flush();

        $this->addFlash('success', 'Your email address has been updated.');

        return $this->redirectToRoute('scaffold_my_account');
    }

    private function sendEmailChangeConfirmation(AbstractUser $user): void
    {
        $confirmationUrl = $this->generateUrl('scaffold_my_account_confirm_email', [
            'token' => $user->getEmailChangeToken()->toRfc4122(),
        ], UrlGeneratorInterface::ABSOLUTE_URL);

        $this->mailer->send((new TemplatedEmail())
            ->from(new Address($this->siteContext->site->contactEmail, $this->siteContext->site->name))
            ->to((string) $user->getPendingEmail())
            ->subject('Confirm your new email address')
            ->htmlTemplate('@ScaffoldCore/my_account/confirm_email_change.html.twig')
            ->textTemplate('@ScaffoldCore/my_account/confirm_email_change.txt.twig')
            ->context([
                'confirmationUrl' => $confirmationUrl,
                'firstName' => $user->getFirstName(),
            ]));
    }
}
