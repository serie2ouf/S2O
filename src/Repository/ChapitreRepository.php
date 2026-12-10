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
     * Une page de chapitres d'un manga, du premier au dernier.
     *
     * @return Chapitre[]
     */
    public function findPageDuLivre(int $livreId, int $debut, int $limite): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.idLivre = :livre')
            ->setParameter('livre', $livreId)
            ->orderBy('c.numChapitre', 'ASC')
            ->setFirstResult($debut)
            ->setMaxResults($limite)
            ->getQuery()
            ->getResult();
    }

    public function countDuLivre(int $livreId): int
    {
        return $this->count(['idLivre' => $livreId]);
    }
}
