<?php

namespace App\Service;

use App\Entity\Amitie;
use App\Entity\Profil;
use App\Repository\AmitieRepository;
use App\Repository\ProfilRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Règles des amis : une seule ligne par paire, pas d'ami avec soi-même ni avec un compte banni.
 * Chaque méthode renvoie le message à afficher à l'utilisateur ; une erreur lève un \DomainException.
 */
final class AmitieService
{
    public function __construct(
        private readonly AmitieRepository $amities,
        private readonly ProfilRepository $profils,
        private readonly EntityManagerInterface $em,
    ) {
    }

    public function demander(int $moiId, int $autreId): string
    {
        if ($moiId === $autreId) {
            throw new \DomainException('Tu ne peux pas t\'ajouter toi-même en ami.');
        }

        $autre = $this->profils->find($autreId);
        if (!$autre instanceof Profil || $autre->estBanni()) {
            throw new \DomainException('Ce profil n\'existe pas ou n\'est plus disponible.');
        }
        $nom = $autre->getNomUtilisateur();

        $existante = $this->amities->entre($moiId, $autreId);
        if (null !== $existante) {
            if ($existante->estAcceptee()) {
                throw new \DomainException(\sprintf('%s est déjà ton ami.', $nom));
            }
            if ($existante->getDemandeur()?->getId() === $moiId) {
                throw new \DomainException(\sprintf('Ta demande à %s est déjà envoyée.', $nom));
            }

            // L'autre m'avait déjà demandé : demander en retour revient à accepter.
            $existante->accepter();
            $this->em->flush();

            return \sprintf('%s et toi êtes maintenant amis !', $nom);
        }

        $amitie = (new Amitie())
            ->setDemandeur($this->em->getReference(Profil::class, $moiId))
            ->setReceveur($this->em->getReference(Profil::class, $autreId));
        $this->em->persist($amitie);
        $this->em->flush();

        return \sprintf('Demande d\'ami envoyée à %s.', $nom);
    }

    public function accepter(int $amitieId, int $moiId): string
    {
        $amitie = $this->amities->find($amitieId);
        // Seul le receveur d'une demande en attente peut l'accepter.
        if (!$amitie || $amitie->estAcceptee() || $amitie->getReceveur()?->getId() !== $moiId) {
            throw new \DomainException('Cette demande n\'existe plus.');
        }

        $amitie->accepter();
        $this->em->flush();

        return \sprintf('%s et toi êtes maintenant amis !', $amitie->getDemandeur()?->getNomUtilisateur());
    }

    /** Refuser une demande reçue, annuler une demande envoyée ou retirer un ami : la ligne est supprimée. */
    public function supprimer(int $amitieId, int $moiId): string
    {
        $amitie = $this->amities->find($amitieId);
        if (!$amitie || !$amitie->concerne($moiId)) {
            throw new \DomainException('Ce lien d\'amitié n\'existe plus.');
        }

        $nom = $amitie->getAutre($moiId)?->getNomUtilisateur();
        $message = match (true) {
            $amitie->estAcceptee() => \sprintf('%s a été retiré de tes amis.', $nom),
            $amitie->getDemandeur()?->getId() === $moiId => \sprintf('Demande à %s annulée.', $nom),
            default => \sprintf('Demande de %s refusée.', $nom),
        };

        $this->em->remove($amitie);
        $this->em->flush();

        return $message;
    }
}
