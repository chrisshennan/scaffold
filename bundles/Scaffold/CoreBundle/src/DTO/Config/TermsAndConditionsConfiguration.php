<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\DTO\Config;

class TermsAndConditionsConfiguration
{
    public function __construct(
        public private(set) string $lastUpdated,
        public private(set) string $contactEmail,
        public private(set) string $siteUrl,
        public private(set) string $jurisdiction,
        public private(set) string $paymentProvider,
    ) {
    }
}
