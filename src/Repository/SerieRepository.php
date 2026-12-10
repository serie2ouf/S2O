<?php

namespace App\Repository;

use App\Entity\Serie;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Serie>
 */
class SerieRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Serie::class);
    }

    /**
     * Séries qui ont au moins une musique (pour le filtre de la page Musique).
     *
     * @return Serie[]
     */
    public function findAvecMusiques(): array
    {
        return $this->createQueryBuilder('s')
            ->andWhere('EXISTS (SELECT m.id FROM App\Entity\Musique m WHERE m.idSerie = s)')
            ->orderBy('s.nomSerie', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Date du dernier épisode de chaque série : [serieId => 'Y-m-d'] (les séries sans épisode daté sont absentes).
     *
     * @return array<int, string>
     */
    public function derniereSortieParSerie(): array
    {
        $lignes = $this->createQueryBuilder('s')
            ->select('s.id AS serieId', 'MAX(e.dateSortie) AS derniereSortie')
            ->innerJoin('s.saisons', 'sa')
            ->innerJoin('sa.episodes', 'e')
            ->andWhere('e.dateSortie IS NOT NULL')
            ->groupBy('s.id')
            ->getQuery()
            ->getArrayResult();

        $dates = [];
        foreach ($lignes as $ligne) {
            $dates[(int) $ligne['serieId']] = $ligne['derniereSortie'] instanceof \DateTimeInterface
                ? $ligne['derniereSortie']->format('Y-m-d')
                : substr((string) $ligne['derniereSortie'], 0, 10);
        }

        return $dates;
    }
}
