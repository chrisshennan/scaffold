<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Analytics;

/**
 * Web analytics settings (`scaffold_core.analytics`). Plausible is off until a domain is set, typically
 * `domain: '%env(default::PLAUSIBLE_DOMAIN)%'` with PLAUSIBLE_DOMAIN set only in production.
 */
final readonly class AnalyticsConfiguration
{
    public string $plausibleDomain;

    public function __construct(
        ?string $plausibleDomain = '',
        public string $plausibleScriptSrc = 'https://plausible.io/js/script.tagged-events.outbound-links.js',
    ) {
        $this->plausibleDomain = trim((string) $plausibleDomain);
    }

    public function isPlausibleEnabled(): bool
    {
        return $this->plausibleDomain !== '';
    }
}
