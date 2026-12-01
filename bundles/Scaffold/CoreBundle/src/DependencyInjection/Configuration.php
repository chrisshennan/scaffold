<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

final class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('scaffold_core');

        $treeBuilder->getRootNode()
            ->children()
                ->scalarNode('user_class')
                    ->defaultValue('Scaffold\\CoreBundle\\Entity\\User')
                ->end()
                ->scalarNode('workspace_class')
                    ->defaultValue('Scaffold\\CoreBundle\\Entity\\Workspace')
                ->end()
                ->scalarNode('author_class')
                    ->defaultValue('Scaffold\\CoreBundle\\Entity\\Author')
                ->end()
                ->scalarNode('blog_content_class')
                    ->defaultValue('Scaffold\\CoreBundle\\Entity\\BlogContent')
                ->end()
                ->arrayNode('site')
                    ->children()
                        ->scalarNode('name')->isRequired()->end()
                        ->scalarNode('strapline')->isRequired()->end()
                        ->scalarNode('contact_email')->isRequired()->end()
                        ->scalarNode('domain')->defaultValue('localhost')->end()
                        ->scalarNode('app_subdomain')->defaultValue('app')->end()
                    ->end()
                ->end()
                ->arrayNode('privacy_policy')
                    ->children()
                        ->scalarNode('last_updated')->isRequired()->end()
                        ->scalarNode('contact_email')->isRequired()->end()
                        ->scalarNode('site_url')->isRequired()->end()
                    ->end()
                ->end()
                ->arrayNode('terms_and_conditions')
                    ->children()
                        ->scalarNode('last_updated')->isRequired()->end()
                        ->scalarNode('contact_email')->isRequired()->end()
                        ->scalarNode('site_url')->isRequired()->end()
                        ->scalarNode('jurisdiction')->isRequired()->end()
                        ->scalarNode('payment_provider')->isRequired()->end()
                    ->end()
                ->end()
                ->arrayNode('monitoring')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->arrayNode('ping_urls')
                            ->defaultValue([])
                            ->useAttributeAsKey('name')
                            ->arrayPrototype()
                                ->scalarPrototype()->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('subscription')
                    ->children()
                        ->scalarNode('cancellation_refund_window_days')->defaultValue(14)->end()
                        ->arrayNode('plans')
                            ->performNoDeepMerging()
                            ->arrayPrototype()
                                ->children()
                                    ->scalarNode('plan_id')->isRequired()->end()
                                    ->scalarNode('name')->isRequired()->end()
                                    ->scalarNode('description')->defaultValue('')->end()
                                    ->scalarNode('price_label')->defaultValue('')->end()
                                    ->arrayNode('plan_map')
                                        ->arrayPrototype()
                                            ->children()
                                                ->scalarNode('provider')->isRequired()->end()
                                                ->scalarNode('identifier')->isRequired()->end()
                                            ->end()
                                        ->end()
                                    ->end()
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end()
        ;

        return $treeBuilder;
    }
}
