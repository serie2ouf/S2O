<?php

namespace App\Repository;

use App\Entity\NoterChapitres;
use App\Entity\Profil;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<NoterChapitres>
 */
class NoterChapitresRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, NoterChapitres::class);
    }

    /**
     * Moyenne et nombre de votes de chaque chapitre noté (sur 10).
     * « * 1.0 » force une moyenne décimale sous SQL Server.
     *
     * @param int[]|null $chapitreIds
     *
     * @return list<array{livreId: int, chapitreId: int, moyenne: float, votes: int}>
     */
    public function statsParChapitre(?int $livreId = null, ?array $chapitreIds = null): array
    {
        $qb = $this->createQueryBuilder('n')
            ->select('l.id AS livreId', 'c.id AS chapitreId')
            ->addSelect('AVG(n.note * 1.0) AS moyenne', 'COUNT(n.id) AS votes')
            ->innerJoin('n.idChapitre', 'c')
            ->innerJoin('c.idLivre', 'l')
            ->groupBy('l.id')
            ->addGroupBy('c.id');

        if (null !== $livreId) {
            $qb->andWhere('l.id = :livre')->setParameter('livre', $livreId);
        }
        if (null !== $chapitreIds) {
            if ([] === $chapitreIds) {
                return [];
            }
            $qb->andWhere('c.id IN (:chapitres)')->setParameter('chapitres', $chapitreIds);
        }

        return array_map(static fn (array $l): array => [
            'livreId' => (int) $l['livreId'],
            'chapitreId' => (int) $l['chapitreId'],
            'moyenne' => (float) $l['moyenne'],
            'votes' => (int) $l['votes'],
        ], $qb->getQuery()->getArrayResult());
    }

    /** Notes déjà données par un utilisateur sur un manga : [chapitreId => note]. */
    public function notesDuProfilPourLivre(Profil $profil, int $livreId): array
    {
        $lignes = $this->createQueryBuilder('n')
            ->select('c.id AS chapitreId', 'n.note AS note')
            ->innerJoin('n.idChapitre', 'c')
            ->andWhere('n.idProfil = :profil')
            ->andWhere('c.idLivre = :livre')
            ->setParameter('profil', $profil)
            ->setParameter('livre', $livreId)
            ->getQuery()
            ->getArrayResult();

        return array_map('intval', array_column($lignes, 'note', 'chapitreId'));
    }
}
