<?php

namespace App\Repository;

use App\Entity\Commentaire;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Commentaire>
 */
class CommentaireRepository extends ServiceEntityRepository
{
    public const LIMITE = 100;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Commentaire::class);
    }

    /**
     * Commentaires d'une cible ('episode', 'chapitre' ou 'saison'), du plus récent au plus ancien.
     *
     * @return list<Commentaire>
     */
    public function pour(string $type, int $cibleId): array
    {
        return $this->pourPlusieurs($type, [$cibleId])[$cibleId] ?? [];
    }

    /**
     * Commentaires de plusieurs cibles d'un même type, rangés par id de cible.
     *
     * @param list<int> $ciblesIds
     *
     * @return array<int, list<Commentaire>>
     */
    public function pourPlusieurs(string $type, array $ciblesIds): array
    {
        if (!isset(Commentaire::CIBLES[$type]) || [] === $ciblesIds) {
            return [];
        }

        $commentaires = $this->createQueryBuilder('c')
            ->addSelect('a')
            ->innerJoin('c.auteur', 'a')
            ->andWhere("IDENTITY(c.$type) IN (:ids)")
            ->setParameter('ids', $ciblesIds)
            ->orderBy('c.dateCommentaire', 'DESC')
            ->setMaxResults(self::LIMITE * \count($ciblesIds))
            ->getQuery()
            ->getResult();

        $parCible = [];
        foreach ($commentaires as $commentaire) {
            $id = match ($type) {
                'episode' => $commentaire->getEpisode()?->getId(),
                'chapitre' => $commentaire->getChapitre()?->getId(),
                'saison' => $commentaire->getSaison()?->getId(),
            };
            if (null !== $id && \count($parCible[$id] ?? []) < self::LIMITE) {
                $parCible[$id][] = $commentaire;
            }
        }

        return $parCible;
    }
}
