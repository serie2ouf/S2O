<?php

namespace App\Entity;

use App\Repository\ProduitRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProduitRepository::class)]
class Produit
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'produits')]
    private ?Serie $idSerie = null;

    #[ORM\ManyToOne(inversedBy: 'produits')]
    private ?Categorie $idCategorie = null;

    #[ORM\Column(length: 255)]
    private ?string $nomProduit = null;

    /** Prix en euros, stocké en DECIMAL(10,2) (pas de float : pas d'erreur d'arrondi). Doctrine le renvoie en texte. */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $prixProduit = null;

    /**
     * Description complète affichée sur la fiche du goodie (texte long).
     * 4000 = taille max d'un NVARCHAR « normal » sur SQL Server (garde les accents et caractères japonais).
     */
    #[ORM\Column(length: 4000)]
    private ?string $descProduit = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imageProduit = null;

    /** Quantité disponible. 0 = rupture de stock. */
    #[ORM\Column(options: ['default' => 0])]
    private int $stock = 0;

    /**
     * Tailles proposées (ex. ["S", "M", "L", "XL"]) pour les vêtements.
     * Vide = produit sans taille.
     *
     * @var list<string>
     */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $tailles = null;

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

    public function getIdCategorie(): ?Categorie
    {
        return $this->idCategorie;
    }

    public function setIdCategorie(?Categorie $idCategorie): static
    {
        $this->idCategorie = $idCategorie;

        return $this;
    }

    public function getNomProduit(): ?string
    {
        return $this->nomProduit;
    }

    public function setNomProduit(string $nomProduit): static
    {
        $this->nomProduit = $nomProduit;

        return $this;
    }

    public function getPrixProduit(): ?float
    {
        return null === $this->prixProduit ? null : (float) $this->prixProduit;
    }

    public function setPrixProduit(float|string $prixProduit): static
    {
        $this->prixProduit = number_format((float) $prixProduit, 2, '.', '');

        return $this;
    }

    public function getDescProduit(): ?string
    {
        return $this->descProduit;
    }

    public function setDescProduit(string $descProduit): static
    {
        $this->descProduit = $descProduit;

        return $this;
    }

    public function getImageProduit(): ?string
    {
        return $this->imageProduit;
    }

    public function setImageProduit(?string $imageProduit): static
    {
        $this->imageProduit = $imageProduit;

        return $this;
    }

    public function getStock(): int
    {
        return $this->stock;
    }

    public function setStock(int $stock): static
    {
        $this->stock = max(0, $stock);

        return $this;
    }

    public function estEnStock(): bool
    {
        return $this->stock > 0;
    }

    /**
     * @return list<string>
     */
    public function getTailles(): array
    {
        return $this->tailles ?? [];
    }

    /**
     * @param list<string>|null $tailles
     */
    public function setTailles(?array $tailles): static
    {
        $tailles = array_values(array_unique(array_filter(array_map('trim', $tailles ?? []), 'strlen')));
        $this->tailles = [] === $tailles ? null : $tailles;

        return $this;
    }

    public function aDesTailles(): bool
    {
        return [] !== $this->getTailles();
    }
}
