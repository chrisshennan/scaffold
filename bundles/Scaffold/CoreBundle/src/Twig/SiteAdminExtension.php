<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Twig;

use Scaffold\CoreBundle\Event\SiteAdminMenuBuildingEvent;
use Scaffold\CoreBundle\SiteAdmin\MenuItem;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Twig\Attribute\AsTwigFunction;

final class SiteAdminExtension
{
    /** @var array<string, list<MenuItem>>|null */
    private ?array $menu = null;

    public function __construct(private readonly EventDispatcherInterface $eventDispatcher)
    {
    }

    /**
     * @return array<string, list<MenuItem>> group label => items, built once per request
     */
    #[AsTwigFunction('scaffold_site_admin_menu')]
    public function menu(): array
    {
        return $this->menu ??= $this->eventDispatcher->dispatch(new SiteAdminMenuBuildingEvent())->getGroups();
    }
}
