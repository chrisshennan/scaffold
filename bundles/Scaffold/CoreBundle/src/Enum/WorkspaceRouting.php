<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Enum;

/**
 * How a project resolves the current workspace (decision scaffold/0001), set via `scaffold_core.workspace_routing`.
 */
enum WorkspaceRouting: string
{
    /** Multi-site: one subdomain per workspace, workspace admin at <workspace>.<domain>/admin. */
    case SUBDOMAIN = 'subdomain';

    /** Single-site: workspace in the path, workspace admin at /workspace/{id}/admin; the bare /admin returns 404. */
    case PATH = 'path';
}
