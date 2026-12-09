<?php

namespace App\Repository;

use App\Entity\Musique;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Musique>
 */
class MusiqueRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Musique::class);
    }

    /**
     * Musiques rangées par série : [['serie' => Serie, 'musiques' => Musique[]], ...].
     *
     * @return list<array{serie: \App\Entity\Serie, musiques: Musique[]}>
     */
    public function findGroupeesParSerie(?int $serieId = null): array
    {
        $qb = $this->createQueryBuilder('m')
            ->addSelect('s')
            ->innerJoin('m.idSerie', 's')
            ->orderBy('s.nomSerie', 'ASC')
            ->addOrderBy('m.anneeSortie', 'ASC')
            ->addOrderBy('m.nomMusique', 'ASC');

        if (null !== $serieId) {
            $qb->andWhere('s.id = :serie')->setParameter('serie', $serieId);
        }

        $groupes = [];
        foreach ($qb->getQuery()->getResult() as $musique) {
            $serie = $musique->getIdSerie();
            $groupes[$serie->getId()]['serie'] = $serie;
            $groupes[$serie->getId()]['musiques'][] = $musique;
        }

        return array_values($groupes);
    }
}
