<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\SiteAdmin;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Scaffold\CoreBundle\Event\SiteAdminDashboardBuildingEvent;
use Scaffold\CoreBundle\Event\SiteAdminMenuBuildingEvent;
use Scaffold\CoreBundle\SiteAdmin\DashboardStat;
use Scaffold\CoreBundle\SiteAdmin\MenuItem;

/**
 * @internal
 */
#[CoversClass(MenuItem::class)]
#[CoversClass(SiteAdminMenuBuildingEvent::class)]
#[CoversClass(SiteAdminDashboardBuildingEvent::class)]
final class SiteAdminMenuTest extends TestCase
{
    /**
     * @return iterable<string, array{string|null, bool}>
     */
    public static function routes(): iterable
    {
        yield 'own route' => ['app_site_admin_blog_index', true];
        yield 'sibling route (edit)' => ['app_site_admin_blog_edit', true];
        yield 'other section' => ['app_site_admin_author_index', false];
        yield 'no route' => [null, false];
    }

    #[DataProvider('routes')]
    public function testActiveStateCoversTheWholeSection(?string $currentRoute, bool $active): void
    {
        $item = new MenuItem('Content', 'Blog posts', 'app_site_admin_blog_index');

        self::assertSame($active, $item->isActive($currentRoute));
    }

    public function testExplicitPrefixKeepsDashboardFromMatchingEverything(): void
    {
        $item = new MenuItem('Overview', 'Dashboard', 'app_site_admin_index', activeRoutePrefix: 'app_site_admin_index');

        self::assertTrue($item->isActive('app_site_admin_index'));
        self::assertFalse($item->isActive('app_site_admin_blog_index'));
    }

    public function testGroupsKeepFirstUseOrderAndSortItemsByPriority(): void
    {
        $event = new SiteAdminMenuBuildingEvent();
        $event->addItem(new MenuItem('Overview', 'Dashboard', 'a'));
        $event->addItem(new MenuItem('Content', 'Authors', 'b', priority: -100));
        $event->addItem(new MenuItem('Content', 'Blog posts', 'c', priority: 100));
        $event->addItem(new MenuItem('Content', 'Projects', 'd'));

        $groups = $event->getGroups();

        self::assertSame(['Overview', 'Content'], array_keys($groups));
        self::assertSame(['Blog posts', 'Projects', 'Authors'], array_map(static fn (MenuItem $i): string => $i->label, $groups['Content']));
    }

    public function testDashboardStatsAreSortedByPriority(): void
    {
        $event = new SiteAdminDashboardBuildingEvent();
        $event->addStat(new DashboardStat('Low', 1, priority: -1));
        $event->addStat(new DashboardStat('High', 2, priority: 10));

        self::assertSame(['High', 'Low'], array_map(static fn (DashboardStat $s): string => $s->label, $event->getStats()));
    }
}
