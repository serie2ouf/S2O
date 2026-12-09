<?php

namespace App\Repository;

use App\Entity\Chapitre;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Chapitre>
 */
class ChapitreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Chapitre::class);
    }

    /**
     * Une page de chapitres d'un manga, du plus récent au plus ancien
     * (les chapitres sans date à la fin, puis par numéro décroissant).
     *
     * @return Chapitre[]
     */
    public function findPageDuLivre(int $livreId, int $debut, int $limite): array
    {
        return $this->createQueryBuilder('c')
            ->addSelect('CASE WHEN c.dateSortie IS NULL THEN 1 ELSE 0 END AS HIDDEN sansDate')
            ->andWhere('c.idLivre = :livre')
            ->setParameter('livre', $livreId)
            ->orderBy('sansDate', 'ASC')
            ->addOrderBy('c.dateSortie', 'DESC')
            ->addOrderBy('c.numChapitre', 'DESC')
            ->setFirstResult($debut)
            ->setMaxResults($limite)
            ->getQuery()
            ->getResult();
    }

    public function countDuLivre(int $livreId): int
    {
        return $this->count(['idLivre' => $livreId]);
    }

    /**
     * Chapitres (avec leur manga) à partir d'une liste d'identifiants, dans n'importe quel ordre.
     *
     * @param int[] $ids
     *
     * @return array<int, Chapitre> [id => Chapitre]
     */
    public function findAvecLivre(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        $chapitres = [];
        foreach ($this->createQueryBuilder('c')
            ->addSelect('l')
            ->innerJoin('c.idLivre', 'l')
            ->andWhere('c.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult() as $chapitre) {
            $chapitres[$chapitre->getId()] = $chapitre;
        }

        return $chapitres;
    }
}
