<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\SiteAdmin;

/**
 * One stat card on the site admin dashboard.
 */
final readonly class DashboardStat
{
    /**
     * @param array<string, scalar> $routeParams
     */
    public function __construct(
        public string $label,
        public int|string $value,
        public ?string $description = null,
        public ?string $route = null,
        public string $icon = 'circle',
        public int $priority = 0,
        public array $routeParams = [],
    ) {
    }
}
