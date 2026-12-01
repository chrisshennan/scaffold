<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\WorkspaceRepository;
use Doctrine\ORM\Mapping as ORM;
use Scaffold\CoreBundle\Entity\AbstractWorkspace;

/**
 * The project's Workspace, the tenant (see docs/decisions/scaffold/0001).
 *
 * This class is intentionally empty and lives in the project, not the bundle: the workspace is the
 * one entity a project extends, because the project's own data belongs to a workspace. Add your
 * relations and fields here (for example a OneToMany to your own entity) and generate a migration.
 *
 * The shipped scaffold_core.yaml points `workspace_class` at this class. User, Author and
 * BlogContent have no equivalent here because the bundle's own classes are used by default.
 */
#[ORM\Entity(repositoryClass: WorkspaceRepository::class)]
class Workspace extends AbstractWorkspace
{
}
