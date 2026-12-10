<?php

namespace App\Panier;

use App\Entity\Produit;

/** Une ligne du panier, avec le produit chargé depuis la base. */
final readonly class LignePanier
{
    public function __construct(
        public string $cle,
        public Produit $produit,
        public ?string $taille,
        public int $qte,
    ) {
    }

    public function getSousTotal(): float
    {
        return $this->qte * (float) $this->produit->getPrixProduit();
    }
}
