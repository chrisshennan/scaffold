<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Subscription;

interface SubscriptionProviderInterface
{
    /**
     * @param array<string, string> $customData Merged into checkout_data.custom alongside workspace_id
     */
    public function createCheckoutUrl(
        string $userEmail,
        string $redirectUrl,
        string $variantId,
        array $customData = [],
    ): string;

    public function cancelSubscription(string $subscriptionIdentifier): void;

    public function refundSubscription(string $subscriptionIdentifier): void;
}
