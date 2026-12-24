<?php

namespace App\Repository;

use App\Entity\Listen;
use App\Entity\Music;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Listen>
 */
class ListenRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Listen::class);
    }

    /**
     * Derniers morceaux écoutés par un membre, chacun une seule fois.
     *
     * @return Music[]
     */
    public function findHistory(User $user, int $limit = 12): array
    {
        $rows = $this->getEntityManager()->createQueryBuilder()
            ->select('m AS music, MAX(l.listenedAt) AS HIDDEN derniere')
            ->from(Music::class, 'm')
            ->innerJoin(Listen::class, 'l', 'WITH', 'l.music = m')
            ->andWhere('l.user = :user')
            ->setParameter('user', $user)
            ->groupBy('m.id')
            ->orderBy('derniere', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return array_column($rows, 'music');
    }

    /**
     * Morceaux les plus écoutés depuis une date.
     *
     * @return array<array{music: Music, total: int}>
     */
    public function findTrending(\DateTimeImmutable $since, int $limit = 8): array
    {
        $rows = $this->getEntityManager()->createQueryBuilder()
            ->select('m AS music, COUNT(l.id) AS total')
            ->from(Music::class, 'm')
            ->innerJoin(Listen::class, 'l', 'WITH', 'l.music = m')
            ->andWhere('l.listenedAt >= :since')
            ->setParameter('since', $since)
            ->groupBy('m.id')
            ->orderBy('total', 'DESC')
            ->addOrderBy('m.id', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return array_map(fn (array $r) => ['music' => $r['music'], 'total' => (int) $r['total']], $rows);
    }

    /**
     * Nombre d'écoutes de chacun des derniers jours, du plus ancien à aujourd'hui.
     *
     * @return array<string, int> date AAAA-MM-JJ => écoutes
     */
    public function countByDay(int $days): array
    {
        $first = new \DateTimeImmutable('today -'.($days - 1).' days');
        $totals = [];
        for ($i = 0; $i < $days; ++$i) {
            $totals[$first->modify("+$i days")->format('Y-m-d')] = 0;
        }

        $dates = $this->createQueryBuilder('l')
            ->select('SUBSTRING(l.listenedAt, 1, 10) AS jour, COUNT(l.id) AS total')
            ->andWhere('l.listenedAt >= :first')
            ->setParameter('first', $first)
            ->groupBy('jour')
            ->getQuery()
            ->getArrayResult();
        foreach ($dates as $row) {
            $totals[$row['jour']] = (int) $row['total'];
        }

        return $totals;
    }
}
