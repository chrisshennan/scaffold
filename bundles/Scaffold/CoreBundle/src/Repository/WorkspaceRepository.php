<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Scaffold\CoreBundle\Entity\AbstractWorkspace;
use Scaffold\CoreBundle\Entity\Workspace;

/**
 * @extends ServiceEntityRepository<AbstractWorkspace>
 */
class WorkspaceRepository extends ServiceEntityRepository
{
    /**
     * @param class-string<AbstractWorkspace> $entityClass
     */
    public function __construct(ManagerRegistry $registry, string $entityClass = Workspace::class)
    {
        parent::__construct($registry, $entityClass);
    }
}
