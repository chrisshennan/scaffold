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

    /**
     * Every post for the admin list: drafts first, then newest publish date first.
     *
     * @return list<AbstractBlogContent>
     */
    public function findForAdmin(): array
    {
        /** @var list<AbstractBlogContent> $result */
        $result = $this->createQueryBuilder('blogPost')
            ->addSelect('author')
            ->leftJoin('blogPost.author', 'author')
            ->addSelect('CASE WHEN blogPost.publishedAt IS NULL THEN 0 ELSE 1 END AS HIDDEN hasDate')
            ->orderBy('hasDate', 'ASC')
            ->addOrderBy('blogPost.publishedAt', 'DESC')
            ->getQuery()
            ->getResult()
        ;

        return $result;
    }

    /**
     * @return array{published: int, scheduled: int, draft: int}
     */
    public function countByStatus(): array
    {
        /** @var array{published: int|string|null, scheduled: int|string|null, draft: int|string|null} $row */
        $row = $this->createQueryBuilder('blogPost')
            ->select(
                'SUM(CASE WHEN blogPost.publishedAt IS NOT NULL AND blogPost.publishedAt <= :now THEN 1 ELSE 0 END) AS published',
                'SUM(CASE WHEN blogPost.publishedAt > :now THEN 1 ELSE 0 END) AS scheduled',
                'SUM(CASE WHEN blogPost.publishedAt IS NULL THEN 1 ELSE 0 END) AS draft',
            )
            ->setParameter('now', new DateTimeImmutable())
            ->getQuery()
            ->getSingleResult()
        ;

        return [
            'published' => (int) $row['published'],
            'scheduled' => (int) $row['scheduled'],
            'draft' => (int) $row['draft'],
        ];
    }

    /**
     * @return list<AbstractBlogContent>
     */
    public function findRecentlyUpdated(int $limit): array
    {
        /** @var list<AbstractBlogContent> $result */
        $result = $this->createQueryBuilder('blogPost')
            ->addSelect('author')
            ->leftJoin('blogPost.author', 'author')
            ->orderBy('blogPost.updatedAt', 'DESC')
            ->addOrderBy('blogPost.publishedAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult()
        ;

        return $result;
    }
}
