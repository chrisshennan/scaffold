<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Scaffold\CoreBundle\Entity\AbstractSubscription;
use Scaffold\CoreBundle\Entity\Subscription;

/**
 * @extends ServiceEntityRepository<AbstractSubscription>
 */
class SubscriptionRepository extends ServiceEntityRepository
{
    /**
     * @param class-string<AbstractSubscription> $entityClass
     */
    public function __construct(ManagerRegistry $registry, string $entityClass = Subscription::class)
    {
        parent::__construct($registry, $entityClass);
    }
}
