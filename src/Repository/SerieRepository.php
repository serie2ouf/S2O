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
}
