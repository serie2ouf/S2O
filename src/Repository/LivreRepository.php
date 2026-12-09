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
     * Tous les mangas avec leur nombre de chapitres et la date de leur dernier chapitre,
     * celui dont le dernier chapitre est le plus récent en premier (sans date : à la fin).
     *
     * @return list<array{livre: Livre, nbChapitres: int, derniereSortie: ?string}>
     */
    public function findAvecNbChapitres(): array
    {
        $lignes = $this->createQueryBuilder('l')
            ->select('l AS livre', 'COUNT(c.id) AS nbChapitres', 'MAX(c.dateSortie) AS derniereSortie')
            ->leftJoin('l.chapitres', 'c')
            // SQL Server : toutes les colonnes de l doivent être dans le GROUP BY.
            ->groupBy('l.id')
            ->addGroupBy('l.titre')
            ->addGroupBy('l.imageLivre')
            ->orderBy('l.titre', 'ASC')
            ->getQuery()
            ->getResult();

        $mangas = array_map(static fn (array $r): array => [
            'livre' => $r['livre'],
            'nbChapitres' => (int) $r['nbChapitres'],
            'derniereSortie' => null === $r['derniereSortie'] ? null : substr((string) $r['derniereSortie'], 0, 10),
        ], $lignes);

        // Tri stable en PHP : à date égale l'ordre alphabétique est gardé.
        usort($mangas, static fn (array $a, array $b): int => [null === $a['derniereSortie'], $b['derniereSortie']] <=> [null === $b['derniereSortie'], $a['derniereSortie']]);

        return $mangas;
    }
}
