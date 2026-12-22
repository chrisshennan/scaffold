<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Security;

use Scaffold\CoreBundle\Enum\WorkspaceRouting;

/**
 * Switches for the public self-service account flows and the bare /admin URL, set via the
 * `scaffold_core.registration_enabled`, `scaffold_core.password_reset_enabled` and
 * `scaffold_core.workspace_routing` config.
 */
final readonly class AuthFeatures
{
    public function __construct(
        public bool $registrationEnabled = true,
        public bool $passwordResetEnabled = true,
        public WorkspaceRouting $workspaceRouting = WorkspaceRouting::SUBDOMAIN,
    ) {
    }

    /**
     * @return list<string> URL paths that must respond 404 with the current switches
     */
    public function disabledPaths(): array
    {
        $routes = [];

        if (!$this->registrationEnabled) {
            array_push($routes, '/register', '/register/thank-you', '/verify/email');
        }

        if (!$this->passwordResetEnabled) {
            array_push($routes, '/forgot-password', '/forgot-password/sent', '/reset-password');
        }

        // Path routing has its workspace admin at /workspace/{id}/admin, so the bare /admin (subdomain routing's
        // workspace admin) has no meaning there.
        if ($this->workspaceRouting === WorkspaceRouting::PATH) {
            $routes[] = '/admin';
        }

        return $routes;
    }

    public function isSubdomainRouting(): bool
    {
        return $this->workspaceRouting === WorkspaceRouting::SUBDOMAIN;
    }
}
