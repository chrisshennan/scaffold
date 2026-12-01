<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Controller\Trait;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

trait RegistrationThankYouTrait
{
    #[Route('/register/thank-you', name: 'scaffold_register_thank_you', methods: ['GET'])]
    public function thankYou(Request $request): Response
    {
        $expiresIn = $request->getSession()->remove('_scaffold_registration_complete');
        if (!$expiresIn) {
            return $this->redirectToRoute('app_register');
        }

        return $this->render('@ScaffoldCore/registration/thank_you.html.twig', [
            'expires_in' => $expiresIn,
        ]);
    }
}
