<?php

namespace App\Entity;

use App\Repository\MusiqueRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MusiqueRepository::class)]
class Musique
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'musiques')]
    private ?Serie $idSerie = null;

    #[ORM\Column(length: 255)]
    private ?string $nomMusique = null;

    #[ORM\Column(length: 255)]
    private ?string $compositeurMusique = null;

    /**
     * Durée en secondes (ex. 90 = 1:30).
     * Avant, la durée était dans une colonne DATE : l'heure était perdue et toutes les durées valaient 0.
     */
    #[ORM\Column(nullable: true)]
    private ?int $dureeSecondes = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTime $anneeSortie = null;

    /** Lien direct vers la vidéo YouTube (facultatif : sinon le site renvoie vers une recherche YouTube). */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $lienYoutube = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIdSerie(): ?Serie
    {
        return $this->idSerie;
    }

    public function setIdSerie(?Serie $idSerie): static
    {
        $this->idSerie = $idSerie;

        return $this;
    }

    public function getNomMusique(): ?string
    {
        return $this->nomMusique;
    }

    public function setNomMusique(string $nomMusique): static
    {
        $this->nomMusique = $nomMusique;

        return $this;
    }

    public function getCompositeurMusique(): ?string
    {
        return $this->compositeurMusique;
    }

    public function setCompositeurMusique(string $compositeurMusique): static
    {
        $this->compositeurMusique = $compositeurMusique;

        return $this;
    }

    public function getDureeSecondes(): ?int
    {
        return $this->dureeSecondes;
    }

    public function setDureeSecondes(?int $dureeSecondes): static
    {
        $this->dureeSecondes = $dureeSecondes;

        return $this;
    }

    /** Durée lisible : « 1:30 », « 1:02:05 », ou null si inconnue. */
    public function getDureeFormatee(): ?string
    {
        if (null === $this->dureeSecondes || $this->dureeSecondes <= 0) {
            return null;
        }
        $h = intdiv($this->dureeSecondes, 3600);
        $m = intdiv($this->dureeSecondes % 3600, 60);
        $s = $this->dureeSecondes % 60;

        return $h > 0 ? \sprintf('%d:%02d:%02d', $h, $m, $s) : \sprintf('%d:%02d', $m, $s);
    }

    public function getAnneeSortie(): ?\DateTime
    {
        return $this->anneeSortie;
    }

    public function setAnneeSortie(\DateTime $anneeSortie): static
    {
        $this->anneeSortie = $anneeSortie;

        return $this;
    }

    public function getLienYoutube(): ?string
    {
        return $this->lienYoutube;
    }

    public function setLienYoutube(?string $lienYoutube): static
    {
        $this->lienYoutube = $lienYoutube;

        return $this;
    }

    /** Le lien YouTube enregistré s'il est valide, sinon une recherche YouTube « titre + compositeur + série ». */
    public function getUrlYoutube(): string
    {
        if (null !== $this->lienYoutube && preg_match('#^https://(www\.|music\.)?(youtube\.com|youtu\.be)/#i', $this->lienYoutube)) {
            return $this->lienYoutube;
        }

        $recherche = trim(\sprintf('%s %s %s', $this->nomMusique, $this->compositeurMusique, $this->idSerie?->getNomSerie() ?? ''));

        return 'https://www.youtube.com/results?search_query='.rawurlencode($recherche);
    }

    public function aUnLienYoutube(): bool
    {
        return $this->getUrlYoutube() === $this->lienYoutube;
    }
}
