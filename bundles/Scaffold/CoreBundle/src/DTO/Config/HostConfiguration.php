<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\DTO\Config;

class HostConfiguration
{
    public function __construct(
        public private(set) string $brochureHost,
        public private(set) string $appHost,
    ) {
    }
}
