<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\DTO\Config;

class PrivacyPolicyConfiguration
{
    public function __construct(
        public private(set) string $lastUpdated,
        public private(set) string $contactEmail,
        public private(set) string $siteUrl,
    ) {
    }
}
