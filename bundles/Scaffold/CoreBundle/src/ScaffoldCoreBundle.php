<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle;

use Symfony\Component\HttpKernel\Bundle\Bundle;

use function dirname;

class ScaffoldCoreBundle extends Bundle
{
    public function getPath(): string
    {
        return dirname(__DIR__);
    }
}
