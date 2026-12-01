<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Controller;

use DateInterval;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Scaffold\CoreBundle\Context\SiteContext;
use Scaffold\CoreBundle\Entity\AbstractUser;
use Scaffold\CoreBundle\Form\User\ForgotPasswordRequestFormType;
use Scaffold\CoreBundle\Form\User\ResetPasswordFormType;
use Scaffold\CoreBundle\Repository\UserRepository;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class ForgotPasswordController extends AbstractController
{
    public function __construct(
        protected readonly MailerInterface $mailer,
        protected readonly SiteContext $siteContext,
    ) {
    }

    #[Route('/forgot-password', name: 'scaffold_forgot_password', methods: ['GET', 'POST'])]
    public function requestReset(Request $request, EntityManagerInterface $entityManager, UserRepository $userRepository): Response
    {
        return $this->handleRequestReset($request, $entityManager, $userRepository);
    }

    #[Route('/forgot-password/sent', name: 'scaffold_forgot_password_sent', methods: ['GET'])]
    public function requestSent(): Response
    {
        return $this->handleRequestSent();
    }

    #[Route('/reset-password', name: 'scaffold_reset_password', methods: ['GET', 'POST'])]
    public function reset(Request $request, EntityManagerInterface $entityManager, UserRepository $userRepository, UserPasswordHasherInterface $userPasswordHasher): Response
    {
        return $this->handleReset($request, $entityManager, $userRepository, $userPasswordHasher);
    }

    /**
     * Extension point: override in an app-level subclass to add project-specific
     * eligibility rules (e.g. tenant/workspace membership) without duplicating the
     * token/email plumbing below.
     */
    protected function isEligibleForPasswordReset(AbstractUser $user): bool
    {
        return true;
    }

    /**
     * Shared handler so app-level subclasses can re-declare the route (e.g. to change
     * the path) without duplicating the request-handling logic.
     */
    protected function handleRequestReset(Request $request, EntityManagerInterface $entityManager, UserRepository $userRepository): Response
    {
        $form = $this->createForm(ForgotPasswordRequestFormType::class, null, [
            'action' => $this->generateUrl('scaffold_forgot_password'),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $email */
            $email = $form->get('email')->getData();

            $user = $userRepository->findOneBy(['email' => $email]);

            if ($user instanceof AbstractUser && $this->isEligibleForPasswordReset($user)) {
                $user->clearResetPasswordToken();
                $user->getResetPasswordToken();
                $user->setResetPasswordRequestedAt(new DateTimeImmutable());
                $entityManager->flush();

                $this->sendResetPasswordEmail($user);
            }

            return $this->redirectToRoute('scaffold_forgot_password_sent');
        }

        return $this->render('@ScaffoldCore/security/forgot_password.html.twig', [
            'forgotPasswordForm' => $form,
        ]);
    }

    protected function handleRequestSent(): Response
    {
        return $this->render('@ScaffoldCore/security/forgot_password_sent.html.twig');
    }

    protected function handleReset(Request $request, EntityManagerInterface $entityManager, UserRepository $userRepository, UserPasswordHasherInterface $userPasswordHasher): Response
    {
        $token = (string) $request->query->get('token', '');

        $user = $token !== '' ? $userRepository->findOneBy(['resetPasswordToken' => $token]) : null;
        $requestedAt = $user?->getResetPasswordRequestedAt();

        if (
            !$user instanceof AbstractUser
            || !$requestedAt instanceof DateTimeImmutable
            || $requestedAt->add(new DateInterval('PT1H')) < new DateTimeImmutable()
        ) {
            throw $this->createNotFoundException();
        }

        $form = $this->createForm(ResetPasswordFormType::class, null, [
            'action' => $this->generateUrl('scaffold_reset_password', ['token' => $token]),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $newPassword */
            $newPassword = $form->get('newPassword')->getData();

            $user->setPassword($userPasswordHasher->hashPassword($user, $newPassword));
            $user->clearResetPasswordToken();
            $entityManager->flush();

            $this->addFlash('success', 'Your password has been changed. Please log in with your new password.');

            return $this->redirectToRoute('app_login');
        }

        return $this->render('@ScaffoldCore/security/reset_password.html.twig', [
            'resetPasswordForm' => $form,
        ]);
    }

    private function sendResetPasswordEmail(AbstractUser $user): void
    {
        $resetUrl = $this->generateUrl('scaffold_reset_password', [
            'token' => $user->getResetPasswordToken()->toRfc4122(),
        ], UrlGeneratorInterface::ABSOLUTE_URL);

        $this->mailer->send((new TemplatedEmail())
            ->from(new Address($this->siteContext->site->contactEmail, $this->siteContext->site->name))
            ->to($user->getEmail())
            ->subject('Reset your password')
            ->htmlTemplate('@ScaffoldCore/emails/reset_password.html.twig')
            ->textTemplate('@ScaffoldCore/emails/reset_password.txt.twig')
            ->context([
                'resetUrl' => $resetUrl,
                'firstName' => $user->getFirstName(),
            ]));
    }
}
