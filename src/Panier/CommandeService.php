<?php

namespace App\Panier;

use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Entity\Profil;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/** Transforme le panier en commande enregistrée en base (pas de paiement réel). */
final class CommandeService
{
    public function __construct(
        private readonly PanierService $panier,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /**
     * Crée la commande, décrémente les stocks et vide le panier.
     * Les produits sont verrouillés pendant la transaction : deux clients ne peuvent pas acheter le dernier exemplaire en même temps.
     *
     * @throws PanierException si le panier est vide ou qu'un produit n'est plus disponible
     */
    public function valider(Profil $profil): Commande
    {
        $lignes = $this->panier->getLignes();
        if ([] === $lignes) {
            throw new PanierException('Ton panier est vide.');
        }

        $commande = $this->em->wrapInTransaction(function () use ($lignes, $profil): Commande {
            // Quantité totale demandée par produit (toutes tailles confondues).
            $demandes = [];
            foreach ($lignes as $ligne) {
                $demandes[$ligne->produit->getId()] = ($demandes[$ligne->produit->getId()] ?? 0) + $ligne->qte;
            }

            foreach ($lignes as $ligne) {
                $produit = $ligne->produit;
                if (!isset($demandes[$produit->getId()])) {
                    continue; // déjà vérifié via une autre taille
                }
                $this->em->refresh($produit, LockMode::PESSIMISTIC_WRITE);
                $qte = $demandes[$produit->getId()];
                unset($demandes[$produit->getId()]);

                if ($produit->getStock() < $qte) {
                    throw new PanierException(\sprintf(
                        'Stock insuffisant pour « %s » : il en reste %d. Modifie la quantité puis valide à nouveau.',
                        $produit->getNomProduit(),
                        $produit->getStock(),
                    ));
                }
                $produit->setStock($produit->getStock() - $qte);
            }

            $commande = (new Commande())
                ->setIdProfil($profil)
                ->setDateCommande(new \DateTime());

            foreach ($lignes as $ligne) {
                $commande->addLigne((new LigneCommande())
                    ->setIdProduit($ligne->produit)
                    ->setQte($ligne->qte)
                    ->setTaille($ligne->taille)
                    ->setPrixUnitaire((float) $ligne->produit->getPrixProduit()));
            }

            $this->em->persist($commande);

            return $commande;
        });

        $this->panier->vider();

        return $commande;
    }
}
