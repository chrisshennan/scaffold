<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Scheduler;

use Symfony\Component\Console\Messenger\RunCommandMessage;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;
use Symfony\Contracts\Cache\CacheInterface;

#[AsSchedule('webhook_monitor')]
final readonly class WebhookMonitorSchedule implements ScheduleProviderInterface
{
    public function __construct(
        #[Autowire(service: 'scheduler.state_cache')]
        private CacheInterface $cache,
    ) {
    }

    public function getSchedule(): Schedule
    {
        return new Schedule()
            ->stateful($this->cache) // persist the last run time so restarts don't push "next run" out another P1D
            ->add(
                RecurringMessage::every('P1D', new RunCommandMessage('scaffold:webhook-monitor:trigger')),
            );
    }
}
