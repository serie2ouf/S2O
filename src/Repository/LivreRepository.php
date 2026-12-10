<?php

namespace App\Repository;

use App\Entity\Livre;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Livre>
 */
class LivreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Livre::class);
    }

    /**
     * Tous les mangas avec leur nombre de chapitres : [['livre' => Livre, 'nbChapitres' => int], ...].
     *
     * @return list<array{livre: Livre, nbChapitres: int}>
     */
    public function findAvecNbChapitres(): array
    {
        $lignes = $this->createQueryBuilder('l')
            ->select('l AS livre', 'COUNT(c.id) AS nbChapitres')
            ->leftJoin('l.chapitres', 'c')
            ->groupBy('l.id')
            ->addGroupBy('l.titre')
            ->orderBy('l.titre', 'ASC')
            ->getQuery()
            ->getResult();

        return array_map(static fn (array $r): array => ['livre' => $r['livre'], 'nbChapitres' => (int) $r['nbChapitres']], $lignes);
    }
}
