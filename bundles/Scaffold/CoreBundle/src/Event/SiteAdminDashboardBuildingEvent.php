<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Event;

use Scaffold\CoreBundle\SiteAdmin\DashboardStat;

/**
 * Mutable collector for the stat cards on the site admin dashboard: listeners call addStat().
 * Cards are shown by descending priority.
 */
final class SiteAdminDashboardBuildingEvent
{
    /** @var list<DashboardStat> */
    private array $stats = [];

    public function addStat(DashboardStat $stat): void
    {
        $this->stats[] = $stat;
    }

    /**
     * @return list<DashboardStat>
     */
    public function getStats(): array
    {
        $stats = $this->stats;
        usort($stats, static fn (DashboardStat $a, DashboardStat $b): int => $b->priority <=> $a->priority);

        return $stats;
    }
}
