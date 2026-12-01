<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Event;

use DateTimeImmutable;
use Scaffold\CoreBundle\DTO\SitemapUrl;

/**
 * Unlike other events in this bundle, this is a mutable collector: it is dispatched
 * once and listeners accumulate URLs into it via addUrl() rather than reacting to
 * immutable data on it.
 */
final class SitemapPopulatingEvent
{
    /** @var list<SitemapUrl> */
    private array $urls = [];

    public function addUrl(string $absoluteUrl, ?DateTimeImmutable $lastModified = null): void
    {
        $this->urls[] = new SitemapUrl($absoluteUrl, $lastModified);
    }

    /**
     * @return list<SitemapUrl>
     */
    public function getUrls(): array
    {
        return $this->urls;
    }
}
