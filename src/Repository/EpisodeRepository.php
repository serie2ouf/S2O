<?php

namespace App\Repository;

use App\Entity\Episode;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Episode>
 */
class EpisodeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Episode::class);
    }

    /**
     * Les derniers épisodes sortis, du plus récent au plus ancien.
     * Les épisodes sans date de sortie passent en dernier.
     *
     * @return Episode[]
     */
    public function findDernieresSorties(int $limite = 20): array
    {
        return $this->createQueryBuilder('e')
            ->addSelect('sa', 's')
            ->addSelect('CASE WHEN e.dateSortie IS NULL THEN 1 ELSE 0 END AS HIDDEN sansDate')
            ->innerJoin('e.idSaison', 'sa')
            ->innerJoin('sa.idSerie', 's')
            ->orderBy('sansDate', 'ASC')
            ->addOrderBy('e.dateSortie', 'DESC')
            ->addOrderBy('e.id', 'DESC')
            ->setMaxResults($limite)
            ->getQuery()
            ->getResult();
    }
}
