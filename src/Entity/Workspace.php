<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\WorkspaceRepository;
use Doctrine\ORM\Mapping as ORM;
use Scaffold\CoreBundle\Entity\AbstractWorkspace;

#[ORM\Entity(repositoryClass: WorkspaceRepository::class)]
class Workspace extends AbstractWorkspace
{
}
