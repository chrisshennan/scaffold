<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\EventListener;

use Scaffold\CoreBundle\Event\SiteAdminDashboardBuildingEvent;
use Scaffold\CoreBundle\Event\SiteAdminMenuBuildingEvent;
use Scaffold\CoreBundle\Repository\AuthorRepository;
use Scaffold\CoreBundle\Repository\BlogContentRepository;
use Scaffold\CoreBundle\SiteAdmin\DashboardStat;
use Scaffold\CoreBundle\SiteAdmin\MenuItem;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * The bundle's own site admin sections: Dashboard, Blog posts and Authors.
 */
final readonly class SiteAdminCoreListener
{
    public const string GROUP_OVERVIEW = 'Overview';
    public const string GROUP_CONTENT = 'Content';

    public function __construct(
        private BlogContentRepository $blogContentRepository,
        private AuthorRepository $authorRepository,
    ) {
    }

    #[AsEventListener(priority: 100)]
    public function onMenu(SiteAdminMenuBuildingEvent $event): void
    {
        $event->addItem(new MenuItem(self::GROUP_OVERVIEW, 'Dashboard', 'app_site_admin_index', 'dashboard', activeRoutePrefix: 'app_site_admin_index'));
        $event->addItem(new MenuItem(self::GROUP_CONTENT, 'Blog posts', 'app_site_admin_blog_index', 'document', 100));
        $event->addItem(new MenuItem(self::GROUP_CONTENT, 'Authors', 'app_site_admin_author_index', 'users', -100));
    }

    #[AsEventListener(priority: 100)]
    public function onDashboard(SiteAdminDashboardBuildingEvent $event): void
    {
        $counts = $this->blogContentRepository->countByStatus();

        $event->addStat(new DashboardStat(
            'Published posts',
            $counts['published'],
            sprintf('%d scheduled', $counts['scheduled']),
            'app_site_admin_blog_index',
            'document',
            100,
        ));
        $event->addStat(new DashboardStat(
            'Drafts',
            $counts['draft'],
            'Posts without a publish date',
            'app_site_admin_blog_index',
            'pencil',
            90,
        ));
        $event->addStat(new DashboardStat(
            'Authors',
            $this->authorRepository->count([]),
            null,
            'app_site_admin_author_index',
            'users',
            -100,
        ));
    }
}
