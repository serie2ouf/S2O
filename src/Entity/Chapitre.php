<?php

namespace App\Entity;

use App\Repository\ChapitreRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ChapitreRepository::class)]
class Chapitre
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'chapitres')]
    private ?Livre $idLivre = null;

    /** Date de sortie : sert à trier les chapitres du plus récent au plus ancien. */
    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateSortie = null;

    #[ORM\Column]
    private ?int $numChapitre = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $titreChapitre = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIdLivre(): ?Livre
    {
        return $this->idLivre;
    }

    public function setIdLivre(?Livre $idLivre): static
    {
        $this->idLivre = $idLivre;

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

    public function getNumChapitre(): ?int
    {
        return $this->numChapitre;
    }

    public function setNumChapitre(int $numChapitre): static
    {
        $this->numChapitre = $numChapitre;

        return $this;
    }

    public function getTitreChapitre(): ?string
    {
        return $this->titreChapitre;
    }

    public function setTitreChapitre(?string $titreChapitre): static
    {
        $this->titreChapitre = $titreChapitre;

        return $this;
    }
}
