<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Controller\Workspace;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Scaffold\CoreBundle\Entity\AbstractSubscription;
use Scaffold\CoreBundle\Entity\AbstractWorkspace;
use Scaffold\CoreBundle\Enum\WorkspaceSubscriptionStatus;
use Scaffold\CoreBundle\Event\SubscriptionCancelledEvent;
use Scaffold\CoreBundle\Form\Workspace\SubscriptionCancelType;
use Scaffold\CoreBundle\Security\Voter\WorkspaceVoter;
use Scaffold\CoreBundle\Subscription\SubscriptionProviderInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Throwable;

#[IsGranted('ROLE_WORKSPACE_ADMIN')]
#[Route('/workspace/{workspace}', host: '%scaffold_core.app_host%')]
final class SubscriptionController extends AbstractController
{
    public function __construct(
        private readonly SubscriptionProviderInterface $subscriptionProvider,
        private readonly EntityManagerInterface $entityManager,
        private readonly EventDispatcherInterface $eventDispatcher,
        #[Autowire(param: 'scaffold_core.subscription_cancellation_refund_window_days')]
        private readonly int $refundWindowDays,
    ) {
    }

    #[Route('/subscription/cancel', name: 'app_workspace_subscription_cancel', methods: ['GET', 'POST'])]
    #[IsGranted(WorkspaceVoter::MEMBER, subject: 'workspace')]
    public function cancel(Request $request, #[MapEntity(mapping: ['workspace' => 'id'])] AbstractWorkspace $workspace): Response
    {
        $subscription = $workspace->getActiveSubscription();

        if ($subscription === null) {
            return $this->redirectToRoute('admin');
        }

        $refundEligible = $this->isRefundEligible($subscription);

        $form = $this->createForm(SubscriptionCancelType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                if ($refundEligible) {
                    $this->subscriptionProvider->refundSubscription($subscription->getSubscriptionIdentifier());
                    $this->subscriptionProvider->cancelSubscription($subscription->getSubscriptionIdentifier());
                    $subscription->setExpiresAt(new DateTimeImmutable());
                } else {
                    $this->subscriptionProvider->cancelSubscription($subscription->getSubscriptionIdentifier());
                }
            } catch (Throwable) {
                $this->addFlash('error', 'We couldn\'t cancel your subscription right now. Please try again shortly.');

                return $this->redirectToRoute('app_workspace_subscription_cancel', ['workspace' => $workspace->getId()]);
            }

            $subscription->setSubscriptionStatus(WorkspaceSubscriptionStatus::CANCELLED);
            $subscription->setCancelledAt(new DateTimeImmutable());
            $subscription->setCancellationReason($form->get('reason')->getData() ?? '');

            $this->entityManager->flush();

            $this->eventDispatcher->dispatch(new SubscriptionCancelledEvent($subscription, $workspace, $refundEligible));

            $this->addFlash(
                'success',
                $refundEligible
                    ? 'Your subscription has been cancelled and refunded in full.'
                    : sprintf(
                        'Your subscription has been cancelled. You\'ll keep access until %s.',
                        $subscription->getExpiresAt()?->format('d M Y') ?? 'the end of your paid period',
                    ),
            );

            return $this->redirectToRoute('admin');
        }

        return $this->render('@ScaffoldCore/subscription/cancel_confirm.html.twig', [
            'subscription' => $subscription,
            'form' => $form,
            'refundEligible' => $refundEligible,
        ]);
    }

    private function isRefundEligible(AbstractSubscription $subscription): bool
    {
        $activatedAt = $subscription->getActivatedAt();

        if ($activatedAt === null) {
            return false;
        }

        $refundDeadline = $activatedAt->modify(sprintf('+%d days', $this->refundWindowDays));

        return new DateTimeImmutable() <= $refundDeadline;
    }
}
