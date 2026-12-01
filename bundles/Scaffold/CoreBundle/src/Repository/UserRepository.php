<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Scaffold\CoreBundle\Entity\AbstractUser;
use Scaffold\CoreBundle\Entity\User;

/**
 * @extends ServiceEntityRepository<AbstractUser>
 */
class UserRepository extends ServiceEntityRepository
{
    /**
     * @param class-string<AbstractUser> $entityClass
     */
    public function __construct(ManagerRegistry $registry, string $entityClass = User::class)
    {
        parent::__construct($registry, $entityClass);
    }
}
