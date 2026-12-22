<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\DTO\Config;

class SiteConfiguration
{
    public function __construct(
        public private(set) string $name,
        public private(set) string $strapline,
        public private(set) string $contactEmail,
    ) {
    }
}
