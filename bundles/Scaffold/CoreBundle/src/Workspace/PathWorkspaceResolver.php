<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Workspace;

use Scaffold\CoreBundle\Entity\AbstractWorkspace;
use Scaffold\CoreBundle\Repository\WorkspaceRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Uid\Uuid;

/**
 * Single-site default: the workspace is in the path, `/workspace/{id}/...`.
 */
final readonly class PathWorkspaceResolver implements WorkspaceResolverInterface
{
    public function __construct(
        private WorkspaceRepository $workspaceRepository,
    ) {
    }

    public function resolve(Request $request): ?ResolvedWorkspace
    {
        // Routing matches against the decoded path, so resolution must too.
        $path = rawurldecode($request->getPathInfo());

        if (!preg_match('#^/workspace/(?<workspaceId>[^/]+)(?<rest>/.*)?$#', $path, $matches)) {
            return null;
        }

        $rest = $matches['rest'] ?? '';
        if ($rest === '/subscribe' || str_starts_with($rest, '/subscribe/')) {
            return null;
        }

        if (!Uuid::isValid($matches['workspaceId'])) {
            return null;
        }

        $workspace = $this->workspaceRepository->find($matches['workspaceId']);
        if (!$workspace instanceof AbstractWorkspace) {
            return null;
        }

        return new ResolvedWorkspace($workspace, sprintf('/workspace/%s/subscribe', $workspace->getId()));
    }
}
