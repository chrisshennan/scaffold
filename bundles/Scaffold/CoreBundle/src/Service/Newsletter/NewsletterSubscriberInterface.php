<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Service\Newsletter;

use Scaffold\CoreBundle\Exception\NewsletterSubscribeException;

interface NewsletterSubscriberInterface
{
    /**
     * @throws NewsletterSubscribeException when the subscription could not be created
     */
    public function subscribe(string $email): void;
}
