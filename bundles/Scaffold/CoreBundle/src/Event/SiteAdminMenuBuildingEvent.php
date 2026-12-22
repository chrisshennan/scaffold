<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Event;

use Scaffold\CoreBundle\SiteAdmin\MenuItem;

/**
 * Mutable collector for the site admin sidebar: listeners call addItem(). The bundle adds Dashboard, Blog posts
 * and Authors; apps add their own sections (e.g. Projects) with a listener instead of overriding templates.
 * Groups are shown in the order they are first used; items within a group by descending priority.
 */
final class SiteAdminMenuBuildingEvent
{
    /** @var list<MenuItem> */
    private array $items = [];

    public function addItem(MenuItem $item): void
    {
        $this->items[] = $item;
    }

    /**
     * @return array<string, list<MenuItem>> group label => items
     */
    public function getGroups(): array
    {
        $groups = [];
        foreach ($this->items as $item) {
            $groups[$item->group][] = $item;
        }
        foreach ($groups as &$items) {
            usort($items, static fn (MenuItem $a, MenuItem $b): int => $b->priority <=> $a->priority);
        }

        return $groups;
    }
}
