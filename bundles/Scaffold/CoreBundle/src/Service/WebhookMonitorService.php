<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Service;

use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Scaffold\CoreBundle\Entity\Subscription;
use Scaffold\CoreBundle\Entity\Webhook;
use Scaffold\CoreBundle\Message\WebhookMessage;
use Symfony\Component\DependencyInjection\ParameterBag\ContainerBagInterface;
use Symfony\Component\Messenger\MessageBusInterface;

final class WebhookMonitorService
{
    private const string PROVIDER = 'test-monitor';
    private const string EVENT = 'subscription_updated';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly MessageBusInterface $bus,
        private readonly ContainerBagInterface $params,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function trigger(): void
    {
        /** @var class-string $workspaceClass */
        $workspaceClass = $this->params->get('scaffold_core.workspace_class');

        $workspace = $this->entityManager
            ->getRepository($workspaceClass)
            ->findOneBy(['name' => 'Scaffold System Workspace']);

        if ($workspace === null) {
            $this->logger->error('Scaffold System Workspace not found — run SystemWorkspaceFixture first');

            return;
        }

        $subscription = $this->entityManager
            ->getRepository(Subscription::class)
            ->findOneBy(['workspace' => $workspace, 'provider' => self::PROVIDER]);

        if ($subscription === null) {
            $subscription = new Subscription()
                ->setProvider(self::PROVIDER)
                ->setWorkspace($workspace);

            $this->entityManager->persist($subscription);
        }

        $webhook = new Webhook()
            ->setProvider(self::PROVIDER)
            ->setEvent(self::EVENT)
            ->setMeta(['subscription_id' => $subscription->getId()->toRfc4122()]);

        $this->entityManager->persist($webhook);
        $this->entityManager->flush();

        $this->bus->dispatch(new WebhookMessage($webhook->getId()));

        $this->logger->info('Webhook monitor triggered', [
            'webhook_id' => $webhook->getId()->toRfc4122(),
            'subscription_id' => $subscription->getId()->toRfc4122(),
        ]);
    }
}
