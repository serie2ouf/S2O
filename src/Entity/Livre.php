<?php

namespace App\Entity;

use App\Repository\LivreRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: LivreRepository::class)]
class Livre
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $titre = null;

    /**
     * @var Collection<int, Chapitre>
     */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imageLivre = null;

    /** Du plus récent au plus ancien (les chapitres sans date en dernier sur SQL Server). */
    #[ORM\OneToMany(targetEntity: Chapitre::class, mappedBy: 'idLivre')]
    #[ORM\OrderBy(['dateSortie' => 'DESC', 'numChapitre' => 'DESC'])]
    private Collection $chapitres;

    public function __construct()
    {
        $this->chapitres = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): static
    {
        $this->titre = $titre;

        return $this;
    }

    /**
     * @return Collection<int, Chapitre>
     */
    public function getImageLivre(): ?string
    {
        return $this->imageLivre;
    }

    public function setImageLivre(?string $imageLivre): static
    {
        $this->imageLivre = $imageLivre;

        return $this;
    }

    public function getChapitres(): Collection
    {
        return $this->chapitres;
    }

    public function addChapitre(Chapitre $chapitre): static
    {
        if (!$this->chapitres->contains($chapitre)) {
            $this->chapitres->add($chapitre);
            $chapitre->setIdLivre($this);
        }

        return $this;
    }

    public function removeChapitre(Chapitre $chapitre): static
    {
        if ($this->chapitres->removeElement($chapitre)) {
            // set the owning side to null (unless already changed)
            if ($chapitre->getIdLivre() === $this) {
                $chapitre->setIdLivre(null);
            }
        }

        return $this;
    }
}
