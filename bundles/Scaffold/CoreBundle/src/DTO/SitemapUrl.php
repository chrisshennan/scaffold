<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\DTO;

use DateTimeImmutable;

final class SitemapUrl
{
    public function __construct(
        public private(set) string $loc,
        public private(set) ?DateTimeImmutable $lastModified = null,
    ) {
    }
}
