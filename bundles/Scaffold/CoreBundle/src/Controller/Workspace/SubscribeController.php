<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Controller\Workspace;

use Doctrine\ORM\EntityManagerInterface;
use Scaffold\CoreBundle\Entity\AbstractWorkspace;
use Scaffold\CoreBundle\Entity\Subscription;
use Scaffold\CoreBundle\Event\SubscriptionCreatingEvent;
use Scaffold\CoreBundle\Security\Voter\WorkspaceVoter;
use Scaffold\CoreBundle\Subscription\SubscriptionProviderInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_WORKSPACE_ADMIN')]
#[Route('/workspace/{workspace}', host: '%scaffold_core.app_host%')]
class SubscribeController extends AbstractController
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
        private readonly SubscriptionProviderInterface $subscriptionProvider,
        private readonly EntityManagerInterface $entityManager,
        private readonly EventDispatcherInterface $eventDispatcher,
        #[Autowire(param: 'scaffold_core.subscription_plans')]
        private readonly array $plans,
    ) {
    }

    #[Route('/subscribe', name: 'app_subscribe', methods: ['GET'])]
    #[IsGranted(WorkspaceVoter::MEMBER, subject: 'workspace')]
    public function subscribe(#[MapEntity(mapping: ['workspace' => 'id'])] AbstractWorkspace $workspace): Response
    {
        if ($workspace->hasValidSubscription()) {
            $this->addCancelledGracePeriodFlash($workspace);

            return $this->redirectToRoute('admin');
        }

        return $this->render('@ScaffoldCore/subscribe/plans.html.twig', [
            'plans' => $this->plans,
            'workspace' => $workspace,
        ]);
    }

    #[Route('/subscribe/success', name: 'app_subscribe_success', methods: ['GET'])]
    #[IsGranted(WorkspaceVoter::MEMBER, subject: 'workspace')]
    public function success(#[MapEntity(mapping: ['workspace' => 'id'])] AbstractWorkspace $workspace): Response
    {
        if ($workspace->hasValidSubscription()) {
            return $this->redirectToRoute('admin');
        }

        return $this->render('@ScaffoldCore/subscribe/success.html.twig');
    }

    #[Route('/subscribe/{planId}', name: 'app_subscribe_checkout', methods: ['POST'])]
    #[IsGranted(WorkspaceVoter::MEMBER, subject: 'workspace')]
    public function checkout(#[MapEntity(mapping: ['workspace' => 'id'])] AbstractWorkspace $workspace, string $planId): Response
    {
        if ($workspace->hasValidSubscription()) {
            $this->addCancelledGracePeriodFlash($workspace);

            return $this->redirectToRoute('admin');
        }

        $plan = $this->findPlan($planId);
        if ($plan === null) {
            throw $this->createNotFoundException('Invalid plan.');
        }

        $variantId = $this->resolveVariantId($plan);

        $subscription = new Subscription();
        $subscription->setProvider(array_first($plan['plan_map'])['provider']);
        $subscription->setMetadata([
            'plan_id' => $plan['plan_id'],
            'plan_name' => $plan['name'],
        ]);
        $workspace->addSubscription($subscription);

        $this->eventDispatcher->dispatch(new SubscriptionCreatingEvent($subscription, $workspace));

        $this->entityManager->persist($subscription);
        $this->entityManager->flush();

        $successUrl = $this->generateUrl('app_subscribe_success', ['workspace' => $workspace->getId()], UrlGeneratorInterface::ABSOLUTE_URL);

        $checkoutUrl = $this->subscriptionProvider->createCheckoutUrl(
            userEmail: (string) $this->getUser()?->getUserIdentifier(),
            redirectUrl: $successUrl,
            variantId: $variantId,
            customData: ['subscription_id' => $subscription->getId()->toRfc4122()],
        );

        return $this->redirect($checkoutUrl);
    }

    /**
     * @param array{plan_id: string, plan_map: list<array{provider: string, identifier: string}>} $plan
     */
    private function resolveVariantId(array $plan): string
    {
        if (empty($plan['plan_map'])) {
            throw $this->createNotFoundException('No variants configured for plan.');
        }

        return array_first($plan['plan_map'])['identifier'];
    }

    /**
     * @return array{plan_id: string, name: string, description: string, price_label: string, plan_map: array<int, array{provider: string, identifier: string}>}|null
     */
    private function findPlan(string $planId): ?array
    {
        return array_find($this->plans, static fn ($plan) => $plan['plan_id'] === $planId);
    }

    private function addCancelledGracePeriodFlash(AbstractWorkspace $workspace): void
    {
        if ($workspace->hasActiveSubscription()) {
            return;
        }

        $subscription = $workspace->getUsableSubscription();
        $expiresAt = $subscription?->getExpiresAt();

        $this->addFlash(
            'warning',
            sprintf(
                'Your subscription is cancelled and stays active until %s. You can\'t start a new subscription until then.',
                $expiresAt?->format('d M Y') ?? 'the end of your paid period',
            ),
        );
    }
}
