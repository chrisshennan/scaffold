<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\Scheduler;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Scaffold\CoreBundle\Scheduler\WebhookMonitorSchedule;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Scheduler\Schedule;

/**
 * @internal
 */
#[CoversClass(WebhookMonitorSchedule::class)]
final class WebhookMonitorScheduleTest extends TestCase
{
    public function testReturnsSchedule(): void
    {
        $schedule = (new WebhookMonitorSchedule(new ArrayAdapter()))->getSchedule();

        self::assertInstanceOf(Schedule::class, $schedule);
    }
}
