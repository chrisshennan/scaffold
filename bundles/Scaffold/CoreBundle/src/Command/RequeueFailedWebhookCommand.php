<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Command;

use Doctrine\ORM\EntityManagerInterface;
use Scaffold\CoreBundle\Enum\WebhookStatus;
use Scaffold\CoreBundle\Message\WebhookMessage;
use Scaffold\CoreBundle\Repository\WebhookRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Uid\UuidV7;

#[AsCommand(
    name: 'scaffold:webhook:requeue-failed',
    description: 'Requeues a failed webhook for reprocessing.',
)]
final class RequeueFailedWebhookCommand extends Command
{
    public function __construct(
        private readonly WebhookRepository $webhookRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly MessageBusInterface $messageBus,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('webhook-id', InputArgument::REQUIRED, 'The UUID of the webhook to requeue.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $webhookId = $input->getArgument('webhook-id');

        if (!UuidV7::isValid($webhookId)) {
            $output->writeln(sprintf('<error>Invalid UUID: %s</error>', $webhookId));

            return Command::FAILURE;
        }

        $webhook = $this->webhookRepository->find(UuidV7::fromString($webhookId));

        if ($webhook === null) {
            $output->writeln(sprintf('<error>Webhook not found: %s</error>', $webhookId));

            return Command::FAILURE;
        }

        if ($webhook->getStatus() !== WebhookStatus::FAILED) {
            $output->writeln(sprintf(
                '<error>Webhook %s has status "%s" — only failed webhooks can be requeued.</error>',
                $webhookId,
                $webhook->getStatus()->value,
            ));

            return Command::FAILURE;
        }

        $webhook->setStatus(WebhookStatus::RECEIVED);
        $this->entityManager->flush();

        $this->messageBus->dispatch(new WebhookMessage($webhook->getId()));

        $output->writeln(sprintf('<info>Webhook %s requeued successfully.</info>', $webhookId));

        return Command::SUCCESS;
    }
}
