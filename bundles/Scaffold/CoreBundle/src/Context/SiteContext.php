<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Context;

use Scaffold\CoreBundle\DTO\Config\HostConfiguration;
use Scaffold\CoreBundle\DTO\Config\PrivacyPolicyConfiguration;
use Scaffold\CoreBundle\DTO\Config\SiteConfiguration;
use Scaffold\CoreBundle\DTO\Config\TermsAndConditionsConfiguration;

class SiteContext
{
    public function __construct(
        public private(set) SiteConfiguration $site,
        public private(set) PrivacyPolicyConfiguration $privacyPolicy,
        public private(set) TermsAndConditionsConfiguration $termsAndConditions,
        public private(set) HostConfiguration $host,
    ) {
    }
}
