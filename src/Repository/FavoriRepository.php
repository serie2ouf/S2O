<?php

namespace App\Repository;

use App\Entity\Favori;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Favori>
 */
class FavoriRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Favori::class);
    }

    /**
     * Ids des cibles mises en favori par le profil, par type : ['episode' => [12, 40], 'personnage' => [], ...].
     *
     * @return array<string, list<int>>
     */
    public function idsParType(int $profilId): array
    {
        $lignes = $this->createQueryBuilder('f')
            ->select(...array_map(static fn (string $type) => "IDENTITY(f.$type) AS $type", array_keys(Favori::TYPES)))
            ->andWhere('IDENTITY(f.profil) = :profil')
            ->setParameter('profil', $profilId)
            ->getQuery()
            ->getArrayResult();

        $ids = array_fill_keys(array_keys(Favori::TYPES), []);
        foreach ($lignes as $ligne) {
            foreach (array_keys(Favori::TYPES) as $type) {
                if (null !== $ligne[$type]) {
                    $ids[$type][] = (int) $ligne[$type];
                }
            }
        }

        return $ids;
    }

    /**
     * Favoris du profil avec leurs cibles chargées, rangés par type (pour la page profil).
     *
     * @return array<string, list<Favori>>
     */
    public function duProfil(int $profilId): array
    {
        $favoris = $this->createQueryBuilder('f')
            ->addSelect('sr', 'sn', 'sns', 'e', 'sa', 'se', 'c', 'cl', 'p', 'ps', 'm', 'ms')
            ->leftJoin('f.serie', 'sr')
            ->leftJoin('f.saison', 'sn')
            ->leftJoin('sn.idSerie', 'sns')
            ->leftJoin('f.chapitre', 'c')
            ->leftJoin('c.idLivre', 'cl')
            ->leftJoin('f.episode', 'e')
            ->leftJoin('e.idSaison', 'sa')
            ->leftJoin('sa.idSerie', 'se')
            ->leftJoin('f.personnage', 'p')
            ->leftJoin('p.idSerie', 'ps')
            ->leftJoin('f.musique', 'm')
            ->leftJoin('m.idSerie', 'ms')
            ->andWhere('IDENTITY(f.profil) = :profil')
            ->setParameter('profil', $profilId)
            ->orderBy('f.dateAjout', 'ASC')
            ->getQuery()
            ->getResult();

        $parType = array_fill_keys(array_keys(Favori::TYPES), []);
        foreach ($favoris as $favori) {
            $parType[$favori->getType()][] = $favori;
        }

        return $parType;
    }
}
