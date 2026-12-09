<?php

namespace App\Repository;

use App\Entity\NoterEpisodes;
use App\Entity\Profil;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<NoterEpisodes>
 */
class NoterEpisodesRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, NoterEpisodes::class);
    }

    /**
     * Moyenne et nombre de votes de chaque épisode noté.
     *
     * Filtres possibles : une liste d'épisodes, une série ou un genre.
     * « * 1.0 » force une moyenne décimale (sinon SQL Server arrondit à l'entier).
     *
     * @param int[]|null $episodeIds
     *
     * @return list<array{serieId: int, saisonId: int, episodeId: int, moyenne: float, votes: int}>
     */
    public function statsParEpisode(?array $episodeIds = null, ?int $serieId = null, ?int $genreId = null): array
    {
        $qb = $this->createQueryBuilder('n')
            ->select('s.id AS serieId', 'sa.id AS saisonId', 'e.id AS episodeId')
            ->addSelect('AVG(n.note * 1.0) AS moyenne', 'COUNT(n.id) AS votes')
            ->innerJoin('n.idEpisode', 'e')
            ->innerJoin('e.idSaison', 'sa')
            ->innerJoin('sa.idSerie', 's')
            ->groupBy('s.id')
            ->addGroupBy('sa.id')
            ->addGroupBy('e.id');

        if (null !== $episodeIds) {
            if ([] === $episodeIds) {
                return [];
            }
            $qb->andWhere('e.id IN (:episodes)')->setParameter('episodes', $episodeIds);
        }

        if (null !== $serieId) {
            $qb->andWhere('s.id = :serie')->setParameter('serie', $serieId);
        }

        if (null !== $genreId) {
            // Sous-requête : évite de dupliquer les lignes quand une série a plusieurs genres.
            $qb->andWhere(':genre MEMBER OF s.genres')->setParameter('genre', $genreId);
        }

        return array_map(static fn (array $ligne): array => [
            'serieId' => (int) $ligne['serieId'],
            'saisonId' => (int) $ligne['saisonId'],
            'episodeId' => (int) $ligne['episodeId'],
            'moyenne' => (float) $ligne['moyenne'],
            'votes' => (int) $ligne['votes'],
        ], $qb->getQuery()->getArrayResult());
    }

    /**
     * Notes déjà données par un utilisateur sur une série : [episodeId => note].
     *
     * @return array<int, int>
     */
    public function notesDuProfilPourSerie(Profil $profil, int $serieId): array
    {
        $lignes = $this->createQueryBuilder('n')
            ->select('e.id AS episodeId', 'n.note AS note')
            ->innerJoin('n.idEpisode', 'e')
            ->innerJoin('e.idSaison', 'sa')
            ->andWhere('n.idProfil = :profil')
            ->andWhere('sa.idSerie = :serie')
            ->setParameter('profil', $profil)
            ->setParameter('serie', $serieId)
            ->getQuery()
            ->getArrayResult();

        return array_map('intval', array_column($lignes, 'note', 'episodeId'));
    }
}
