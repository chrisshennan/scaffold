<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Controller;

use Psr\Log\LoggerInterface;
use Scaffold\CoreBundle\Exception\InvalidNewsletterEmailException;
use Scaffold\CoreBundle\Exception\NewsletterSubscribeException;
use Scaffold\CoreBundle\Security\RegistrationSpamGuard;
use Scaffold\CoreBundle\Service\Newsletter\NewsletterSubscriberInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class NewsletterController extends AbstractController
{
    public const string CSRF_TOKEN_ID = 'scaffold_newsletter';

    public function __construct(
        private readonly RegistrationSpamGuard $spamGuard,
        private readonly NewsletterSubscriberInterface $subscriber,
        private readonly ValidatorInterface $validator,
        private readonly LoggerInterface $logger,
        private readonly RateLimiterFactoryInterface $newsletterSubscribeLimiter,
    ) {
    }

    #[Route('/newsletter', name: 'scaffold_newsletter_signup', methods: ['GET'])]
    public function signup(): Response
    {
        return $this->render('@ScaffoldCore/newsletter/signup.html.twig', [
            'form_token' => $this->spamGuard->createFormToken(),
            'csrf_token_id' => self::CSRF_TOKEN_ID,
        ]);
    }

    #[Route('/newsletter/thank-you', name: 'scaffold_newsletter_thank_you', methods: ['GET'])]
    public function thankYou(): Response
    {
        return $this->render('@ScaffoldCore/newsletter/thank_you.html.twig');
    }

    #[IsCsrfTokenValid(self::CSRF_TOKEN_ID, '_token')]
    #[Route('/subscribe/ajax', name: 'scaffold_newsletter_subscribe_ajax', methods: ['POST'], format: 'json')]
    public function subscribe(Request $request): JsonResponse
    {
        if (!$this->newsletterSubscribeLimiter->create($request->getClientIp() ?? 'unknown')->consume()->isAccepted()) {
            return new JsonResponse(
                ['success' => false, 'error' => 'Too many sign-up attempts, please try again later.'],
                Response::HTTP_TOO_MANY_REQUESTS,
            );
        }

        $payload = $request->getPayload();
        $email = trim($payload->getString('email'));

        $violations = $this->validator->validate($email, [
            new NotBlank(),
            new Email(),
            new Length(max: 255),
        ]);
        if (count($violations) > 0) {
            return $this->invalidEmailResponse();
        }

        $success = new JsonResponse(['success' => true, 'redirect' => $this->generateUrl('scaffold_newsletter_thank_you')]);

        // Bots get the same generic success as humans, but nothing is sent to Beehiiv.
        if ($this->spamGuard->isSpam($payload->getString('website'), $payload->getString('formToken'), $email)) {
            return $success;
        }

        try {
            $this->subscriber->subscribe($email);
        } catch (InvalidNewsletterEmailException) {
            return $this->invalidEmailResponse();
        } catch (NewsletterSubscribeException $exception) {
            $this->logger->error('Newsletter subscription failed', ['exception' => $exception->getMessage()]);

            return new JsonResponse(
                ['success' => false, 'error' => 'Sorry, we could not sign you up right now. Please try again later.'],
                Response::HTTP_BAD_GATEWAY,
            );
        }

        return $success;
    }

    private function invalidEmailResponse(): JsonResponse
    {
        return new JsonResponse(
            ['success' => false, 'error' => 'The email address is invalid, please update and try again.'],
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }
}
