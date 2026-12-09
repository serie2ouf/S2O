<?php

namespace App\Repository;

use App\Entity\Commande;
use App\Entity\Profil;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Commande>
 */
class CommandeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Commande::class);
    }

    /**
     * Commandes d'un utilisateur, la plus récente en premier.
     *
     * @return Commande[]
     */
    public function findDuProfil(Profil $profil): array
    {
        return $this->createQueryBuilder('c')
            ->addSelect('l', 'p')
            ->leftJoin('c.lignes', 'l')
            ->leftJoin('l.idProduit', 'p')
            ->andWhere('c.idProfil = :profil')
            ->setParameter('profil', $profil)
            ->orderBy('c.dateCommande', 'DESC')
            ->addOrderBy('c.id', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
