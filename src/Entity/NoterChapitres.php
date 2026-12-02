<?php

namespace App\Entity;

use App\Repository\NoterChapitresRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: NoterChapitresRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_NOTE_CHAPITRE_PROFIL', columns: ['id_chapitre_id', 'id_profil_id'])]
class NoterChapitres
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?int $note = null;

    #[ORM\ManyToOne(targetEntity: Chapitre::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Chapitre $idChapitre = null;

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

    public function getIdChapitre(): ?Chapitre
    {
        return $this->idChapitre;
    }

    public function setIdChapitre(?Chapitre $idChapitre): static
    {
        $this->idChapitre = $idChapitre;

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