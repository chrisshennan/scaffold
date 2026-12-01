<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Entity;

use Doctrine\ORM\Mapping as ORM;
use Scaffold\CoreBundle\Repository\WorkspaceRepository;

#[ORM\Entity(repositoryClass: WorkspaceRepository::class)]
class Workspace extends AbstractWorkspace
{
}
