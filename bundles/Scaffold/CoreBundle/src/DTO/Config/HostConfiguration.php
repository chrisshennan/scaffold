<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\DTO\Config;

class HostConfiguration
{
    public function __construct(
        private(set) string $brochureHost,
        private(set) string $appHost,
    ) {
    }
}
