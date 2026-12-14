<?php

namespace App\Repository;

use App\Entity\Amitie;
use App\Entity\Profil;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Amitie>
 */
class AmitieRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Amitie::class);
    }

    /** La ligne qui relie deux profils, dans un sens ou dans l'autre (ou null). */
    public function entre(int $profilA, int $profilB): ?Amitie
    {
        return $this->createQueryBuilder('a')
            ->andWhere('(IDENTITY(a.demandeur) = :a AND IDENTITY(a.receveur) = :b) OR (IDENTITY(a.demandeur) = :b AND IDENTITY(a.receveur) = :a)')
            ->setParameter('a', $profilA)
            ->setParameter('b', $profilB)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function sontAmis(int $profilA, int $profilB): bool
    {
        return (bool) $this->entre($profilA, $profilB)?->estAcceptee();
    }

    /**
     * Amitiés acceptées du profil, avec les deux profils chargés.
     *
     * @return list<Amitie>
     */
    public function acceptees(int $profilId): array
    {
        return $this->avecProfils()
            ->andWhere('a.statut = :statut')
            ->andWhere('IDENTITY(a.demandeur) = :moi OR IDENTITY(a.receveur) = :moi')
            ->setParameter('statut', Amitie::STATUT_ACCEPTEE)
            ->setParameter('moi', $profilId)
            ->getQuery()
            ->getResult();
    }

    /** @return list<Amitie> demandes en attente que le profil a reçues */
    public function demandesRecues(int $profilId): array
    {
        return $this->avecProfils()
            ->andWhere('a.statut = :statut')
            ->andWhere('IDENTITY(a.receveur) = :moi')
            ->setParameter('statut', Amitie::STATUT_EN_ATTENTE)
            ->setParameter('moi', $profilId)
            ->orderBy('a.dateDemande', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /** @return list<Amitie> demandes en attente que le profil a envoyées */
    public function demandesEnvoyees(int $profilId): array
    {
        return $this->avecProfils()
            ->andWhere('a.statut = :statut')
            ->andWhere('IDENTITY(a.demandeur) = :moi')
            ->setParameter('statut', Amitie::STATUT_EN_ATTENTE)
            ->setParameter('moi', $profilId)
            ->orderBy('a.dateDemande', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function nbDemandesRecues(int $profilId): int
    {
        return (int) $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->andWhere('a.statut = :statut')
            ->andWhere('IDENTITY(a.receveur) = :moi')
            ->setParameter('statut', Amitie::STATUT_EN_ATTENTE)
            ->setParameter('moi', $profilId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Pour une liste de profils, l'état du lien avec $moi : 'ami', 'envoyee', 'recue' (absent = aucun lien).
     *
     * @param list<int> $autresIds
     *
     * @return array<int, string>
     */
    public function etatsAvec(int $moi, array $autresIds): array
    {
        if ([] === $autresIds) {
            return [];
        }

        $lignes = $this->createQueryBuilder('a')
            ->select('IDENTITY(a.demandeur) AS demandeur', 'IDENTITY(a.receveur) AS receveur', 'a.statut')
            ->andWhere('(IDENTITY(a.demandeur) = :moi AND IDENTITY(a.receveur) IN (:autres)) OR (IDENTITY(a.receveur) = :moi AND IDENTITY(a.demandeur) IN (:autres))')
            ->setParameter('moi', $moi)
            ->setParameter('autres', $autresIds)
            ->getQuery()
            ->getArrayResult();

        $etats = [];
        foreach ($lignes as $l) {
            $autre = (int) $l['demandeur'] === $moi ? (int) $l['receveur'] : (int) $l['demandeur'];
            $etats[$autre] = Amitie::STATUT_ACCEPTEE === $l['statut']
                ? 'ami'
                : ((int) $l['demandeur'] === $moi ? 'envoyee' : 'recue');
        }

        return $etats;
    }

    private function avecProfils(): \Doctrine\ORM\QueryBuilder
    {
        return $this->createQueryBuilder('a')
            ->addSelect('d', 'r')
            ->innerJoin('a.demandeur', 'd')
            ->innerJoin('a.receveur', 'r');
    }
}
