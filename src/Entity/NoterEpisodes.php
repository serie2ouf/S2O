<?php

namespace App\Entity;

use App\Repository\NoterEpisodesRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: NoterEpisodesRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_NOTE_EPISODE_PROFIL', columns: ['id_episode_id', 'id_profil_id'])]
class NoterEpisodes
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?int $note = null;

    #[ORM\ManyToOne(targetEntity: Episode::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Episode $idEpisode = null;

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

    public function getIdEpisode(): ?Episode
    {
        return $this->idEpisode;
    }

    public function setIdEpisode(?Episode $idEpisode): static
    {
        $this->idEpisode = $idEpisode;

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