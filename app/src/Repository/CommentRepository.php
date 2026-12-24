<?php

namespace App\Repository;

use App\Entity\Comment;
use App\Entity\Music;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Comment>
 */
class CommentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Comment::class);
    }

    /**
     * @return Comment[]
     */
    public function findForMusic(Music $music, int $limit = 50): array
    {
        return $this->createQueryBuilder('c')
            ->innerJoin('c.author', 'a')
            ->addSelect('a')
            ->andWhere('c.music = :music')
            ->setParameter('music', $music)
            ->orderBy('c.createdAt', 'DESC')
            ->addOrderBy('c.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
