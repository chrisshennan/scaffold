<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Workspace;

use Symfony\Component\HttpFoundation\Request;

/**
 * Works out which workspace a request's subscription must be enforced for (decision scaffold/0001: a workspace is
 * the tenant, wherever it is addressed from).
 *
 * The bundle ships PathWorkspaceResolver (`/workspace/{id}/...`, single-site). A multi-site project (one subdomain per
 * workspace) implements this interface and aliases it in its own services.yaml.
 *
 * Implementations must validate untrusted input (decode the path, check ids) before looking anything up, and fail
 * closed: when in doubt, return null and let routing/authorization answer 403/404.
 */
interface WorkspaceResolverInterface
{
    /**
     * Returns null when the request needs no subscription enforcement: it is not workspace admin, it is the
     * subscribe flow itself (which must stay reachable), or it names no valid workspace. Application admin
     * (`/site-admin/*`) is never workspace admin.
     */
    public function resolve(Request $request): ?ResolvedWorkspace;
}
