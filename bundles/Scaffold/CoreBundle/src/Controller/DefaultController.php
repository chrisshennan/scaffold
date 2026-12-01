<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Controller;

use Scaffold\CoreBundle\DTO\Config\TermsAndConditionsConfiguration;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DefaultController extends AbstractController
{
    /**
     * @param list<array{
     *   plan_id: string,
     *   name: string,
     *   description: string,
     *   price_label: string,
     *   plan_map: list<array{
     *     provider: string, identifier: string
     *   }>
     * }> $plans
     */
    public function __construct(
        #[Autowire(param: 'scaffold_core.subscription_plans')]
        private readonly array $plans,
    ) {
    }

    #[Route('/privacy-policy', name: 'scaffold_core_bundle_privacy_policy', methods: ['GET'])]
    public function privacyPolicy(): Response
    {
        return $this->render('@ScaffoldCore/default/privacyPolicy.html.twig');
    }

    #[Route('/terms', name: 'scaffold_core_bundle_terms', methods: ['GET'])]
    public function terms(
        TermsAndConditionsConfiguration $termsAndConditionsConfiguration,
    ): Response {
        return $this->render('@ScaffoldCore/default/terms.html.twig');
    }

    #[Route('/pricing', name: 'scaffold_core_bundle_pricing', methods: ['GET'])]
    public function pricing(): Response
    {
        return $this->render('@ScaffoldCore/default/pricing.html.twig', [
            'plans' => $this->plans,
        ]);
    }
}
