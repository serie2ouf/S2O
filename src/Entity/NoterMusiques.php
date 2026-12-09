<?php

namespace App\Entity;

use App\Repository\NoterMusiquesRepository;
use Doctrine\ORM\Mapping as ORM;

/** Note (0 à 10) donnée par un utilisateur à une musique. Une seule note par utilisateur et par musique. */
#[ORM\Entity(repositoryClass: NoterMusiquesRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_NOTE_MUSIQUE_PROFIL', columns: ['id_musique_id', 'id_profil_id'])]
class NoterMusiques
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?int $note = null;

    #[ORM\ManyToOne(targetEntity: Musique::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Musique $idMusique = null;

    #[ORM\ManyToOne(targetEntity: Profil::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Profil $idProfil = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNote(): ?int
    {
        return $this->note;
    }

    public function setNote(int $note): static
    {
        $this->note = $note;

        return $this;
    }

    public function getIdMusique(): ?Musique
    {
        return $this->idMusique;
    }

    public function setIdMusique(?Musique $idMusique): static
    {
        $this->idMusique = $idMusique;

        return $this;
    }

    public function getIdProfil(): ?Profil
    {
        return $this->idProfil;
    }

    public function setIdProfil(?Profil $idProfil): static
    {
        $this->idProfil = $idProfil;

        return $this;
    }
}
