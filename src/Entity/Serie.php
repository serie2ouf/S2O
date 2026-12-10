<?php

namespace App\Entity;

use App\Repository\SerieRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SerieRepository::class)]
class Serie
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $nomSerie = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imageSerie = null;

    #[ORM\Column(nullable: true)]
    private ?int $ageRequis = null;

    /**
     * @var Collection<int, Produit>
     */
    #[ORM\OneToMany(targetEntity: Produit::class, mappedBy: 'idSerie')]
    private Collection $produits;

    /**
     * @var Collection<int, Saison>
     */
    #[ORM\OneToMany(targetEntity: Saison::class, mappedBy: 'idSerie')]
    /** La saison la plus récente en premier. */
    #[ORM\OrderBy(['dateSaison' => 'DESC', 'numSaison' => 'DESC'])]
    private Collection $saisons;

    /**
     * @var Collection<int, Personnage>
     */
    #[ORM\OneToMany(targetEntity: Personnage::class, mappedBy: 'idSerie')]
    private Collection $personnages;

    /**
     * @var Collection<int, Musique>
     */
    #[ORM\OneToMany(targetEntity: Musique::class, mappedBy: 'idSerie')]
    private Collection $musiques;

    /**
     * @var Collection<int, Genre>
     */
    #[ORM\ManyToMany(targetEntity: Genre::class, inversedBy: 'series')]
    #[ORM\JoinTable(name: 'serie_genre')]
    private Collection $genres;

    public function __construct()
    {
        $this->produits = new ArrayCollection();
        $this->saisons = new ArrayCollection();
        $this->personnages = new ArrayCollection();
        $this->musiques = new ArrayCollection();
        $this->genres = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNomSerie(): ?string
    {
        return $this->nomSerie;
    }

    public function setNomSerie(string $nomSerie): static
    {
        $this->nomSerie = $nomSerie;

        return $this;
    }

    public function getImageSerie(): ?string
    {
        return $this->imageSerie;
    }

    public function setImageSerie(?string $imageSerie): static
    {
        $this->imageSerie = $imageSerie;

        return $this;
    }

    public function getAgeRequis(): ?int
    {
        return $this->ageRequis;
    }

    public function setAgeRequis(?int $ageRequis): static
    {
        $this->ageRequis = $ageRequis;

        return $this;
    }

    /**
     * @return Collection<int, Produit>
     */
    public function getProduits(): Collection
    {
        return $this->produits;
    }

    public function addProduit(Produit $produit): static
    {
        if (!$this->produits->contains($produit)) {
            $this->produits->add($produit);
            $produit->setIdSerie($this);
        }

        return $this;
    }

    public function removeProduit(Produit $produit): static
    {
        if ($this->produits->removeElement($produit)) {
            if ($produit->getIdSerie() === $this) {
                $produit->setIdSerie(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Saison>
     */
    public function getSaisons(): Collection
    {
        return $this->saisons;
    }

    public function addSaison(Saison $saison): static
    {
        if (!$this->saisons->contains($saison)) {
            $this->saisons->add($saison);
            $saison->setIdSerie($this);
        }

        return $this;
    }

    public function removeSaison(Saison $saison): static
    {
        if ($this->saisons->removeElement($saison)) {
            if ($saison->getIdSerie() === $this) {
                $saison->setIdSerie(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Personnage>
     */
    public function getPersonnages(): Collection
    {
        return $this->personnages;
    }

    public function addPersonnage(Personnage $personnage): static
    {
        if (!$this->personnages->contains($personnage)) {
            $this->personnages->add($personnage);
            $personnage->setIdSerie($this);
        }

        return $this;
    }

    public function removePersonnage(Personnage $personnage): static
    {
        if ($this->personnages->removeElement($personnage)) {
            if ($personnage->getIdSerie() === $this) {
                $personnage->setIdSerie(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Musique>
     */
    public function getMusiques(): Collection
    {
        return $this->musiques;
    }

    public function addMusique(Musique $musique): static
    {
        if (!$this->musiques->contains($musique)) {
            $this->musiques->add($musique);
            $musique->setIdSerie($this);
        }

        return $this;
    }

    public function removeMusique(Musique $musique): static
    {
        if ($this->musiques->removeElement($musique)) {
            if ($musique->getIdSerie() === $this) {
                $musique->setIdSerie(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Genre>
     */
    public function getGenres(): Collection
    {
        return $this->genres;
    }

    public function addGenre(Genre $genre): static
    {
        if (!$this->genres->contains($genre)) {
            $this->genres->add($genre);
        }

        return $this;
    }

    public function removeGenre(Genre $genre): static
    {
        $this->genres->removeElement($genre);

        return $this;
    }
}