<?php

namespace App\Entity;

use App\Repository\AmitieRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Lien d'amitié entre deux profils.
 *
 * Une seule ligne par paire, quel que soit le sens (vérifié par AmitieService) :
 *  - « en_attente » : le demandeur attend la réponse du receveur ;
 *  - « acceptee »   : les deux profils sont amis et peuvent discuter.
 * Un refus ou une suppression d'ami efface simplement la ligne.
 */
#[ORM\Entity(repositoryClass: AmitieRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_AMITIE_PAIRE', columns: ['demandeur_id', 'receveur_id'])]
class Amitie
{
    public const STATUT_EN_ATTENTE = 'en_attente';
    public const STATUT_ACCEPTEE = 'acceptee';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Profil $demandeur = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Profil $receveur = null;

    #[ORM\Column(length: 20)]
    private string $statut = self::STATUT_EN_ATTENTE;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dateDemande;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateReponse = null;

    public function __construct()
    {
        $this->dateDemande = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDemandeur(): ?Profil
    {
        return $this->demandeur;
    }

    public function setDemandeur(Profil $demandeur): static
    {
        $this->demandeur = $demandeur;

        return $this;
    }

    public function getReceveur(): ?Profil
    {
        return $this->receveur;
    }

    public function setReceveur(Profil $receveur): static
    {
        $this->receveur = $receveur;

        return $this;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function estAcceptee(): bool
    {
        return self::STATUT_ACCEPTEE === $this->statut;
    }

    public function accepter(): static
    {
        $this->statut = self::STATUT_ACCEPTEE;
        $this->dateReponse = new \DateTimeImmutable();

        return $this;
    }

    public function getDateDemande(): \DateTimeImmutable
    {
        return $this->dateDemande;
    }

    public function getDateReponse(): ?\DateTimeImmutable
    {
        return $this->dateReponse;
    }

    /** L'autre profil de la paire, vu depuis $moi. */
    public function getAutre(Profil|int $moi): ?Profil
    {
        $moiId = $moi instanceof Profil ? $moi->getId() : $moi;

        return $this->demandeur?->getId() === $moiId ? $this->receveur : $this->demandeur;
    }

    public function concerne(int $profilId): bool
    {
        return $this->demandeur?->getId() === $profilId || $this->receveur?->getId() === $profilId;
    }
}
