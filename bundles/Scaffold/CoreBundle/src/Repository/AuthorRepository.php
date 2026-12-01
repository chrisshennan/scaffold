<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Scaffold\CoreBundle\Entity\AbstractAuthor;
use Scaffold\CoreBundle\Entity\Author;

/**
 * @extends ServiceEntityRepository<AbstractAuthor>
 */
class AuthorRepository extends ServiceEntityRepository
{
    /**
     * @param class-string<AbstractAuthor> $entityClass
     */
    public function __construct(ManagerRegistry $registry, string $entityClass = Author::class)
    {
        parent::__construct($registry, $entityClass);
    }
}
