<?php

declare(strict_types=1);

namespace App\Tests\Unit\Scaffold\CoreBundle\Security;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Scaffold\CoreBundle\Enum\WorkspaceRouting;
use Scaffold\CoreBundle\Security\AuthFeatures;

/**
 * @internal
 */
#[CoversClass(AuthFeatures::class)]
final class AuthFeaturesTest extends TestCase
{
    public function testEverythingIsEnabledByDefault(): void
    {
        $features = new AuthFeatures();

        self::assertTrue($features->registrationEnabled);
        self::assertTrue($features->passwordResetEnabled);
        self::assertSame(WorkspaceRouting::SUBDOMAIN, $features->workspaceRouting);
        self::assertTrue($features->isSubdomainRouting());
        self::assertSame([], $features->disabledPaths());
    }

    public function testDisablingRegistration(): void
    {
        $routes = (new AuthFeatures(registrationEnabled: false))->disabledPaths();

        self::assertSame(['/register', '/register/thank-you', '/verify/email'], $routes);
    }

    public function testDisablingPasswordReset(): void
    {
        $routes = (new AuthFeatures(passwordResetEnabled: false))->disabledPaths();

        self::assertSame(['/forgot-password', '/forgot-password/sent', '/reset-password'], $routes);
    }

    public function testPathRoutingDisablesBareAdmin(): void
    {
        $features = new AuthFeatures(workspaceRouting: WorkspaceRouting::PATH);

        self::assertSame(['/admin'], $features->disabledPaths());
        self::assertFalse($features->isSubdomainRouting());
    }
}
