<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Service\Ping;

interface PingServiceInterface
{
    public function supports(string $url): bool;

    public function ping(string $url): void;
}
