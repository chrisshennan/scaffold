<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle;

use Override;
use Scaffold\CoreBundle\DependencyInjection\Compiler\ErrorPagesPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

use function dirname;

class ScaffoldCoreBundle extends Bundle
{
    public function getPath(): string
    {
        return dirname(__DIR__);
    }

    #[Override]
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->addCompilerPass(new ErrorPagesPass());
    }
}
