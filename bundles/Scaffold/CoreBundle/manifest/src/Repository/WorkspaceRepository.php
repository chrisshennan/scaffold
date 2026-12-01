<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Workspace;
use Doctrine\Persistence\ManagerRegistry;
use Scaffold\CoreBundle\Repository\WorkspaceRepository as ScaffoldWorkspaceRepository;

/**
 * Repository for the project's own Workspace entity (App\Entity\Workspace).
 *
 * It exists so the project's Workspace has a repository bound to its own class (the bundle's
 * repository is generic); add project-specific workspace queries here.
 */
class WorkspaceRepository extends ScaffoldWorkspaceRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Workspace::class);
    }
}
