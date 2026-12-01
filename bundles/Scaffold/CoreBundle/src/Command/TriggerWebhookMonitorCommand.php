<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Command;

use Scaffold\CoreBundle\Service\WebhookMonitorService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'scaffold:webhook-monitor:trigger',
    description: 'Manually trigger the webhook queue monitor.',
)]
final class TriggerWebhookMonitorCommand extends Command
{
    public function __construct(
        private readonly WebhookMonitorService $webhookMonitorService,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->webhookMonitorService->trigger();
        $output->writeln('Webhook monitor triggered.');

        return Command::SUCCESS;
    }
}
