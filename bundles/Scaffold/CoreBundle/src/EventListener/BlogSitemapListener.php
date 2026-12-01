<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\EventListener;

use Scaffold\CoreBundle\Event\SitemapPopulatingEvent;
use Scaffold\CoreBundle\Repository\BlogContentRepository;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AsEventListener]
final class BlogSitemapListener
{
    /**
     * Sitemap protocol caps a single file at 50,000 URLs; findPublished()'s own
     * default limit is 100, so we must pass an explicit limit here to avoid
     * silently truncating the sitemap.
     */
    private const int MAX_POSTS = 5000;

    public function __construct(
        private readonly BlogContentRepository $blogContentRepository,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function __invoke(SitemapPopulatingEvent $event): void
    {
        foreach ($this->blogContentRepository->findPublished(0, self::MAX_POSTS) as $post) {
            $slug = $post->getSlug();
            if ($slug === null) {
                continue;
            }

            $event->addUrl(
                $this->urlGenerator->generate(
                    'scaffold_core_site_blogcontent_show',
                    ['post' => $slug],
                    UrlGeneratorInterface::ABSOLUTE_URL,
                ),
                $post->getPublishedAt(),
            );
        }
    }
}
