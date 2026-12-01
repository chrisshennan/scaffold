<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\DTO;

use DateTimeImmutable;

final class SitemapUrl
{
    public function __construct(
        private(set) string $loc,
        private(set) ?DateTimeImmutable $lastModified = null,
    ) {
    }
}
