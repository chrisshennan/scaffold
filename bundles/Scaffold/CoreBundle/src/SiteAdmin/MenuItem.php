<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\SiteAdmin;

/**
 * One link in the site admin sidebar.
 */
final readonly class MenuItem
{
    /**
     * @param string                $icon              name understood by @ScaffoldCore/site/admin/_icons.html.twig
     * @param array<string, scalar> $routeParams
     * @param string|null           $activeRoutePrefix highlights the item for every route starting with it
     *                                                 (defaults to the route minus its last _segment)
     */
    public function __construct(
        public string $group,
        public string $label,
        public string $route,
        public string $icon = 'circle',
        public int $priority = 0,
        public array $routeParams = [],
        public ?string $activeRoutePrefix = null,
    ) {
    }

    public function isActive(?string $currentRoute): bool
    {
        if ($currentRoute === null) {
            return false;
        }
        if ($currentRoute === $this->route) {
            return true;
        }

        $prefix = $this->activeRoutePrefix ?? substr($this->route, 0, (int) strrpos($this->route, '_') + 1);

        return $prefix !== '' && $prefix !== $this->route && str_starts_with($currentRoute, $prefix);
    }
}
