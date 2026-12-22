<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Controller\Site\Admin;

use Scaffold\CoreBundle\Event\SiteAdminDashboardBuildingEvent;
use Scaffold\CoreBundle\Repository\BlogContentRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

class DefaultController extends AbstractController
{
    private const int RECENT_POSTS = 5;

    #[Route('/site-admin', name: 'app_site_admin_index', methods: ['GET'])]
    public function admin(EventDispatcherInterface $eventDispatcher, BlogContentRepository $blogContentRepository): Response
    {
        $dashboard = $eventDispatcher->dispatch(new SiteAdminDashboardBuildingEvent());

        return $this->render('@ScaffoldCore/site/admin/default/index.html.twig', [
            'stats' => $dashboard->getStats(),
            'recent_posts' => $blogContentRepository->findRecentlyUpdated(self::RECENT_POSTS),
        ]);
    }
}
