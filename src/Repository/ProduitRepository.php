<?php

namespace App\Repository;

use App\Entity\Produit;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Produit>
 */
class ProduitRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Produit::class);
    }

    /**
     * Goodies de la boutique : ceux en stock d'abord, puis par nom.
     *
     * @return Produit[]
     */
    public function findCatalogue(?int $categorieId = null): array
    {
        $qb = $this->createQueryBuilder('p')
            ->addSelect('s', 'c')
            ->leftJoin('p.idSerie', 's')
            ->leftJoin('p.idCategorie', 'c')
            ->addSelect('CASE WHEN p.stock > 0 THEN 0 ELSE 1 END AS HIDDEN rupture')
            ->orderBy('rupture', 'ASC')
            ->addOrderBy('p.nomProduit', 'ASC');

        if (null !== $categorieId) {
            $qb->andWhere('c.id = :categorie')->setParameter('categorie', $categorieId);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Autres goodies de la même série (ou, à défaut, de la même catégorie).
     *
     * @return Produit[]
     */
    public function findSimilaires(Produit $produit, int $limite = 4): array
    {
        $qb = $this->createQueryBuilder('p')
            ->andWhere('p.id != :id')
            ->setParameter('id', $produit->getId())
            ->orderBy('p.nomProduit', 'ASC')
            ->setMaxResults($limite);

        if (null !== $produit->getIdSerie()) {
            $qb->andWhere('p.idSerie = :serie')->setParameter('serie', $produit->getIdSerie());
        } elseif (null !== $produit->getIdCategorie()) {
            $qb->andWhere('p.idCategorie = :categorie')->setParameter('categorie', $produit->getIdCategorie());
        } else {
            return [];
        }

        return $qb->getQuery()->getResult();
    }
}
