<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Controller;

use Scaffold\CoreBundle\Event\SitemapPopulatingEvent;
use Scaffold\CoreBundle\Service\SitemapXmlBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

class SitemapController extends AbstractController
{
    #[Route('/sitemap.xml.gz', name: 'scaffold_core_site_sitemap', methods: ['GET'])]
    public function __invoke(
        EventDispatcherInterface $eventDispatcher,
        SitemapXmlBuilder $xmlBuilder,
        CacheInterface $cache,
    ): Response {
        $gzipped = $cache->get(
            'sitemap.xml.gz',
            static function (ItemInterface $item) use ($eventDispatcher, $xmlBuilder): string {
                $item->expiresAfter(3600);

                $event = new SitemapPopulatingEvent();
                $eventDispatcher->dispatch($event);

                $xml = $xmlBuilder->build($event->getUrls());

                return (string) gzencode($xml, 9);
            },
        );

        return new Response($gzipped, Response::HTTP_OK, [
            'Content-Type' => 'application/gzip',
            'Content-Disposition' => 'inline; filename="sitemap.xml.gz"',
        ]);
    }
}
