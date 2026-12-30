<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\DependencyInjection;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Scaffold\CoreBundle\DependencyInjection\Configuration;
use Symfony\Component\Config\Definition\Processor;

/**
 * @internal
 */
#[CoversClass(Configuration::class)]
final class ConfigurationTest extends TestCase
{
    public function testRegistrationAndPasswordResetDefaultToEnabled(): void
    {
        $config = $this->process([]);

        self::assertTrue($config['registration_enabled']);
        self::assertTrue($config['password_reset_enabled']);
        self::assertSame('subdomain', $config['workspace_routing']);
    }

    public function testSwitchesCanBeTurnedOff(): void
    {
        $config = $this->process(['registration_enabled' => false, 'password_reset_enabled' => false, 'workspace_routing' => 'path']);

        self::assertFalse($config['registration_enabled']);
        self::assertFalse($config['password_reset_enabled']);
        self::assertSame('path', $config['workspace_routing']);
    }

    public function testPlausibleIsOffByDefault(): void
    {
        $config = $this->process([]);

        self::assertSame('', $config['analytics']['plausible']['domain']);
        self::assertSame('https://plausible.io/js/script.tagged-events.outbound-links.js', $config['analytics']['plausible']['script_src']);
    }

    public function testPlausibleCanBeConfigured(): void
    {
        $config = $this->process(['analytics' => ['plausible' => ['domain' => 'example.com', 'script_src' => 'https://stats.example.com/js/script.js']]]);

        self::assertSame('example.com', $config['analytics']['plausible']['domain']);
        self::assertSame('https://stats.example.com/js/script.js', $config['analytics']['plausible']['script_src']);
    }

    /**
     * @param array<string, mixed> $extra
     *
     * @return array<string, mixed>
     */
    private function process(array $extra): array
    {
        $base = [
            'site' => ['name' => 'x', 'strapline' => 'x', 'contact_email' => 'x@example.com'],
        ];

        return (new Processor())->processConfiguration(new Configuration(), [$extra + $base]);
    }
}
