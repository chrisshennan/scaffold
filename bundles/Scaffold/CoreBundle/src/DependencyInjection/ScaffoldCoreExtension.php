<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\DependencyInjection;

use Scaffold\CoreBundle\Analytics\AnalyticsConfiguration;
use Scaffold\CoreBundle\Context\SiteContext;
use Scaffold\CoreBundle\DTO\Config\HostConfiguration;
use Scaffold\CoreBundle\DTO\Config\PrivacyPolicyConfiguration;
use Scaffold\CoreBundle\DTO\Config\SiteConfiguration;
use Scaffold\CoreBundle\DTO\Config\TermsAndConditionsConfiguration;
use Scaffold\CoreBundle\Entity\AbstractAuthor;
use Scaffold\CoreBundle\Entity\AbstractBlogContent;
use Scaffold\CoreBundle\Entity\AbstractUser;
use Scaffold\CoreBundle\Entity\AbstractWorkspace;
use Scaffold\CoreBundle\Enum\WorkspaceRouting;
use Scaffold\CoreBundle\Security\AuthFeatures;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

final class ScaffoldCoreExtension extends Extension implements PrependExtensionInterface
{
    /**
     * This method is called before any bundle configuration is loaded.
     * We use it to tell Twig: "Hey, I have templates in this folder!".
     */
    public function prepend(ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $container->getExtensionConfig($this->getAlias()));

        $container->setParameter('scaffold_core.user_class', $config['user_class']);
        $container->setParameter('scaffold_core.workspace_class', $config['workspace_class']);
        $container->setParameter('scaffold_core.author_class', $config['author_class']);
        $container->setParameter('scaffold_core.blog_content_class', $config['blog_content_class']);
        $container->setParameter('scaffold_core.subscription_plans', $config['subscription']['plans'] ?? []);
        $container->setParameter('scaffold_core.subscription_cancellation_refund_window_days', $config['subscription']['cancellation_refund_window_days'] ?? 14);
        $container->setParameter('scaffold_core.monitoring.ping_urls', $config['monitoring']['ping_urls'] ?? []);
        $container->setParameter('scaffold_core.brochure_host', $config['site']['domain']);
        $container->setParameter('scaffold_core.app_host', $config['site']['app_subdomain'].'.'.$config['site']['domain']);

        if ($container->hasExtension('doctrine')) {
            $container->prependExtensionConfig('doctrine', [
                'orm' => [
                    'resolve_target_entities' => [
                        AbstractUser::class => $config['user_class'],
                        AbstractWorkspace::class => $config['workspace_class'],
                        AbstractAuthor::class => $config['author_class'],
                        AbstractBlogContent::class => $config['blog_content_class'],
                    ],
                ],
            ]);
        }

        // If Twig isn't installed in the app, do nothing
        if (!$container->hasExtension('twig')) {
            return;
        }

        // 1. Register the templates folder
        $container->prependExtensionConfig('twig', [
            'globals' => [
                'scaffold_core' => '@'.SiteContext::class,
                'scaffold_auth' => '@'.AuthFeatures::class,
                'scaffold_analytics' => '@'.AnalyticsConfiguration::class,
            ],
        ]);

        // 2. Register Assets (Add this!)
        if ($container->hasExtension('framework')) {
            $container->prependExtensionConfig('framework', [
                'asset_mapper' => [
                    'paths' => [
                        // Logic: Map the 'assets' folder to the 'scaffold-core' namespace
                        // result: assets/scaffold.js -> available as 'scaffold-core/scaffold.js'
                        __DIR__.'/../../assets' => 'scaffold-core',
                    ],
                ],
            ]);
        }
    }

    public function load(array $configs, ContainerBuilder $container): void
    {
        // 1. Validate Config
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        // 2. Load Services (Commands, etc)
        $loader = new YamlFileLoader($container, new FileLocator(__DIR__.'/../../config'));
        $loader->load('services.yaml');

        $container->setParameter('scaffold_core.user_class', $config['user_class']);
        $container->setParameter('scaffold_core.workspace_class', $config['workspace_class']);
        $container->setParameter('scaffold_core.author_class', $config['author_class']);
        $container->setParameter('scaffold_core.blog_content_class', $config['blog_content_class']);
        $container->setParameter('scaffold_core.subscription_plans', $config['subscription']['plans'] ?? []);
        $container->setParameter('scaffold_core.subscription_cancellation_refund_window_days', $config['subscription']['cancellation_refund_window_days'] ?? 14);
        $container->setParameter('scaffold_core.monitoring.ping_urls', $config['monitoring']['ping_urls'] ?? []);
        $container->setParameter('scaffold_core.brochure_host', $config['site']['domain']);
        $container->setParameter('scaffold_core.app_host', $config['site']['app_subdomain'].'.'.$config['site']['domain']);
        $container->setParameter('scaffold_core.newsletter.beehiiv_api_key', $config['newsletter']['beehiiv_api_key']);
        $container->setParameter('scaffold_core.newsletter.beehiiv_publication_id', $config['newsletter']['beehiiv_publication_id']);

        $container->register(AuthFeatures::class, AuthFeatures::class)
            ->setArguments([
                '$registrationEnabled' => $config['registration_enabled'],
                '$passwordResetEnabled' => $config['password_reset_enabled'],
                '$workspaceRouting' => WorkspaceRouting::from($config['workspace_routing']),
            ]);

        $container->register(AnalyticsConfiguration::class, AnalyticsConfiguration::class)
            ->setArguments([
                '$plausibleDomain' => $config['analytics']['plausible']['domain'],
                '$plausibleScriptSrc' => $config['analytics']['plausible']['script_src'],
            ]);

        $container->register(SiteConfiguration::class, SiteConfiguration::class)
            ->setArguments([
                '$name' => $config['site']['name'],
                '$strapline' => $config['site']['strapline'],
                '$contactEmail' => $config['site']['contact_email'],
            ]);

        $container->register(PrivacyPolicyConfiguration::class, PrivacyPolicyConfiguration::class)
            ->setArguments([
                '$lastUpdated' => $config['privacy_policy']['last_updated'],
                '$contactEmail' => $config['privacy_policy']['contact_email'],
                '$siteUrl' => $config['privacy_policy']['site_url'],
            ]);

        $container->register(TermsAndConditionsConfiguration::class, TermsAndConditionsConfiguration::class)
            ->setArguments([
                '$lastUpdated' => $config['terms_and_conditions']['last_updated'],
                '$contactEmail' => $config['terms_and_conditions']['contact_email'],
                '$siteUrl' => $config['terms_and_conditions']['site_url'],
                '$jurisdiction' => $config['terms_and_conditions']['jurisdiction'],
                '$paymentProvider' => $config['terms_and_conditions']['payment_provider'],
            ]);

        $container->register(HostConfiguration::class, HostConfiguration::class)
            ->setArguments([
                '$brochureHost' => $config['site']['domain'],
                '$appHost' => $config['site']['app_subdomain'].'.'.$config['site']['domain'],
            ]);
    }
}
