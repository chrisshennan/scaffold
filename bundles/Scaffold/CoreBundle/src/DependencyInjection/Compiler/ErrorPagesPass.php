<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\DependencyInjection\Compiler;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

use function dirname;

/**
 * Supplies the bundle's error pages under Twig's own "@Twig" namespace.
 *
 * A compiler pass rather than `twig.paths`: configured paths are searched before the app's
 * templates/bundles/TwigBundle/, which would stop a project overriding these pages. Appending here puts them last.
 */
final class ErrorPagesPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition('twig.loader.native_filesystem')) {
            return;
        }

        $container->getDefinition('twig.loader.native_filesystem')
            ->addMethodCall('addPath', [dirname(__DIR__, 3).'/templates/error_pages', 'Twig']);
    }
}
