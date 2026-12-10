<?php

namespace App\Repository;

use App\Entity\NoterMusiques;
use App\Entity\Profil;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<NoterMusiques>
 */
class NoterMusiquesRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, NoterMusiques::class);
    }

    /**
     * Moyenne et nombre de votes par musique : [musiqueId => ['moyenne' => float, 'votes' => int]].
     * « * 1.0 » force une moyenne décimale (sinon SQL Server arrondit à l'entier).
     *
     * @param int[] $musiqueIds
     *
     * @return array<int, array{moyenne: float, votes: int}>
     */
    public function statsParMusique(array $musiqueIds): array
    {
        if ([] === $musiqueIds) {
            return [];
        }

        $lignes = $this->createQueryBuilder('n')
            ->select('m.id AS musiqueId', 'AVG(n.note * 1.0) AS moyenne', 'COUNT(n.id) AS votes')
            ->innerJoin('n.idMusique', 'm')
            ->andWhere('m.id IN (:musiques)')
            ->setParameter('musiques', $musiqueIds)
            ->groupBy('m.id')
            ->getQuery()
            ->getArrayResult();

        $stats = [];
        foreach ($lignes as $ligne) {
            $stats[(int) $ligne['musiqueId']] = ['moyenne' => (float) $ligne['moyenne'], 'votes' => (int) $ligne['votes']];
        }

        return $stats;
    }

    /**
     * Notes déjà données par un utilisateur : [musiqueId => note].
     *
     * @param int[] $musiqueIds
     *
     * @return array<int, int>
     */
    public function notesDuProfil(Profil $profil, array $musiqueIds): array
    {
        if ([] === $musiqueIds) {
            return [];
        }

        $lignes = $this->createQueryBuilder('n')
            ->select('m.id AS musiqueId', 'n.note AS note')
            ->innerJoin('n.idMusique', 'm')
            ->andWhere('n.idProfil = :profil')
            ->andWhere('m.id IN (:musiques)')
            ->setParameter('profil', $profil)
            ->setParameter('musiques', $musiqueIds)
            ->getQuery()
            ->getArrayResult();

        return array_map('intval', array_column($lignes, 'note', 'musiqueId'));
    }
}
