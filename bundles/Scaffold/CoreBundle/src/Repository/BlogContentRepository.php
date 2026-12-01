<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Repository;

use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Query\Parameter;
use Doctrine\Persistence\ManagerRegistry;
use Scaffold\CoreBundle\Entity\AbstractBlogContent;
use Scaffold\CoreBundle\Entity\BlogContent;

/**
 * @extends ServiceEntityRepository<AbstractBlogContent>
 */
class BlogContentRepository extends ServiceEntityRepository
{
    /**
     * @param class-string<AbstractBlogContent> $entityClass
     */
    public function __construct(ManagerRegistry $registry, string $entityClass = BlogContent::class)
    {
        parent::__construct($registry, $entityClass);
    }

    /**
     * @return array<AbstractBlogContent>
     */
    public function findPublished(int $offset = 0, int $limit = 100): array
    {
        $queryBuilder = $this->createQueryBuilder('blogPost')
            ->where('blogPost.publishedAt <= :publishedAt')
        ;

        $queryBuilder->orderBy('blogPost.publishedAt', 'DESC');

        $queryBuilder->setParameters(new ArrayCollection([
            new Parameter('publishedAt', new DateTimeImmutable()),
        ]));

        $queryBuilder
            ->setFirstResult($offset)
            ->setMaxResults($limit)
        ;

        return $queryBuilder->getQuery()->getResult();
    }
}
