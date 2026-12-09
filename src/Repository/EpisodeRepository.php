<?php

namespace App\Repository;

use App\Entity\Episode;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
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
    public function findDernieresSorties(int $limite = 20, int $debut = 0, ?int $genreId = null): array
    {
        return $this->filtreSorties($genreId)
            ->addSelect('sa', 's')
            ->addSelect('CASE WHEN e.dateSortie IS NULL THEN 1 ELSE 0 END AS HIDDEN sansDate')
            ->orderBy('sansDate', 'ASC')
            ->addOrderBy('e.dateSortie', 'DESC')
            ->addOrderBy('e.id', 'DESC')
            ->setFirstResult($debut)
            ->setMaxResults($limite)
            ->getQuery()
            ->getResult();
    }

    /** Nombre d'épisodes (pour la pagination), éventuellement filtrés par genre. */
    public function countSorties(?int $genreId = null): int
    {
        return (int) $this->filtreSorties($genreId)
            ->select('COUNT(e.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    private function filtreSorties(?int $genreId): QueryBuilder
    {
        $qb = $this->createQueryBuilder('e')
            ->innerJoin('e.idSaison', 'sa')
            ->innerJoin('sa.idSerie', 's');

        if (null !== $genreId) {
            $qb->andWhere(':genre MEMBER OF s.genres')->setParameter('genre', $genreId);
        }

        return $qb;
    }

    /**
     * Épisodes (avec saison et série) à partir d'une liste d'identifiants.
     *
     * @param int[] $ids
     *
     * @return array<int, Episode> [id => Episode]
     */
    public function findAvecSerie(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        $episodes = [];
        foreach ($this->createQueryBuilder('e')
            ->addSelect('sa', 's')
            ->innerJoin('e.idSaison', 'sa')
            ->innerJoin('sa.idSerie', 's')
            ->andWhere('e.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult() as $episode) {
            $episodes[$episode->getId()] = $episode;
        }

        return $episodes;
    }
}
