<?php

namespace App\Entity;

use App\Repository\EpisodeRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EpisodeRepository::class)]
class Episode
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'episodes')]
    private ?Saison $idSaison = null;

    #[ORM\Column]
    private ?int $numEpisode = null;

    #[ORM\Column(length: 255)]
    private ?string $titreEpisode = null;

    /** Date de diffusion de l'épisode (sert à trier les « dernières sorties »). */
    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateSortie = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIdSaison(): ?Saison
    {
        return $this->idSaison;
    }

    public function setIdSaison(?Saison $idSaison): static
    {
        $this->idSaison = $idSaison;

        return $this;
    }

    public function getNumEpisode(): ?int
    {
        return $this->numEpisode;
    }

    public function setNumEpisode(int $numEpisode): static
    {
        $this->numEpisode = $numEpisode;

        return $this;
    }

    public function getTitreEpisode(): ?string
    {
        return $this->titreEpisode;
    }

    public function setTitreEpisode(string $titreEpisode): static
    {
        $this->titreEpisode = $titreEpisode;

        return $this;
    }

    public function getDateSortie(): ?\DateTimeImmutable
    {
        return $this->dateSortie;
    }

    public function setDateSortie(?\DateTimeImmutable $dateSortie): static
    {
        $this->dateSortie = $dateSortie;

        return $this;
    }
}
