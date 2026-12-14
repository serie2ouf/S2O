<?php

namespace App\Repository;

use App\Entity\Message;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Rappel des colonnes : idProfil = EXPÉDITEUR, idProfilEnvoyer = DESTINATAIRE (profil à qui le message est envoyé).
 *
 * @extends ServiceEntityRepository<Message>
 */
class MessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Message::class);
    }

    /**
     * Les $limite derniers messages échangés entre deux profils, du plus ancien au plus récent.
     * Avec $apresId, seulement les messages plus récents que celui-là (rafraîchissement du chat).
     *
     * @return list<Message>
     */
    public function conversation(int $profilA, int $profilB, int $apresId = 0, int $limite = 100): array
    {
        $messages = $this->createQueryBuilder('m')
            ->andWhere('(IDENTITY(m.idProfil) = :a AND IDENTITY(m.idProfilEnvoyer) = :b) OR (IDENTITY(m.idProfil) = :b AND IDENTITY(m.idProfilEnvoyer) = :a)')
            ->andWhere('m.id > :apres')
            ->setParameter('a', $profilA)
            ->setParameter('b', $profilB)
            ->setParameter('apres', $apresId)
            ->orderBy('m.dateMessage', 'DESC')
            ->addOrderBy('m.id', 'DESC')
            ->setMaxResults($limite)
            ->getQuery()
            ->getResult();

        return array_reverse($messages);
    }

    /** Marque comme lus les messages que $expediteur a envoyés à $destinataire. */
    public function marquerLus(int $destinataire, int $expediteur): void
    {
        $this->getEntityManager()->createQuery(
            'UPDATE '.Message::class.' m SET m.lu = true
             WHERE IDENTITY(m.idProfilEnvoyer) = :dest AND IDENTITY(m.idProfil) = :exp AND m.lu = false'
        )
            ->setParameter('dest', $destinataire)
            ->setParameter('exp', $expediteur)
            ->execute();
    }

    public function nbNonLus(int $destinataire): int
    {
        return (int) $this->createQueryBuilder('m')
            ->select('COUNT(m.id)')
            ->andWhere('IDENTITY(m.idProfilEnvoyer) = :dest')
            ->andWhere('m.lu = false')
            ->setParameter('dest', $destinataire)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Pour chaque correspondant : nombre de messages non lus et date du dernier message échangé.
     *
     * @return array<int, array{nonLus: int, dernier: ?\DateTimeInterface}>
     */
    public function resumeParCorrespondant(int $profilId): array
    {
        $resume = [];

        $nonLus = $this->createQueryBuilder('m')
            ->select('IDENTITY(m.idProfil) AS exp', 'COUNT(m.id) AS nb')
            ->andWhere('IDENTITY(m.idProfilEnvoyer) = :moi')
            ->andWhere('m.lu = false')
            ->setParameter('moi', $profilId)
            ->groupBy('m.idProfil')
            ->getQuery()
            ->getArrayResult();
        foreach ($nonLus as $l) {
            $resume[(int) $l['exp']] = ['nonLus' => (int) $l['nb'], 'dernier' => null];
        }

        foreach (['idProfil' => 'idProfilEnvoyer', 'idProfilEnvoyer' => 'idProfil'] as $moiCol => $autreCol) {
            $lignes = $this->createQueryBuilder('m')
                ->select("IDENTITY(m.$autreCol) AS autre", 'MAX(m.dateMessage) AS dernier')
                ->andWhere("IDENTITY(m.$moiCol) = :moi")
                ->setParameter('moi', $profilId)
                ->groupBy("m.$autreCol")
                ->getQuery()
                ->getArrayResult();
            foreach ($lignes as $l) {
                $id = (int) $l['autre'];
                $date = null !== $l['dernier'] ? new \DateTimeImmutable((string) $l['dernier']) : null;
                $resume[$id] ??= ['nonLus' => 0, 'dernier' => null];
                if (null === $resume[$id]['dernier'] || ($date && $date > $resume[$id]['dernier'])) {
                    $resume[$id]['dernier'] = $date;
                }
            }
        }

        return $resume;
    }
}
