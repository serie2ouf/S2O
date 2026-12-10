<?php

namespace App\Panier;

use App\Entity\Produit;
use App\Repository\ProduitRepository;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Panier stocké en session : accessible sans compte, depuis n'importe quelle page.
 *
 * En session on ne garde que des identifiants et des quantités :
 *   ['12' => ['produit' => 12, 'taille' => null, 'qte' => 2], '7-M' => ['produit' => 7, 'taille' => 'M', 'qte' => 1]]
 * Les prix sont toujours relus en base, donc un prix modifié est pris en compte tout de suite.
 */
final class PanierService
{
    public const CLE_SESSION = 'panier';
    public const QTE_MAX = 99;

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly ProduitRepository $produitRepository,
    ) {
    }

    /**
     * @throws PanierException si la taille est invalide ou le stock insuffisant
     */
    public function ajouter(Produit $produit, int $qte = 1, ?string $taille = null): void
    {
        if ($qte < 1) {
            throw new PanierException('La quantité doit être au moins de 1.');
        }

        $taille = $this->verifierTaille($produit, $taille);
        $cle = self::cle($produit->getId(), $taille);
        $contenu = $this->lire();
        $nouvelleQte = ($contenu[$cle]['qte'] ?? 0) + $qte;

        $this->verifierStock($produit, $this->qteAutresLignes($contenu, $produit->getId(), $cle) + $nouvelleQte);

        $contenu[$cle] = ['produit' => $produit->getId(), 'taille' => $taille, 'qte' => min($nouvelleQte, self::QTE_MAX)];
        $this->ecrire($contenu);
    }

    /**
     * Change la quantité d'une ligne (0 = retirer la ligne).
     *
     * @throws PanierException si le stock est insuffisant
     */
    public function modifier(string $cle, int $qte): void
    {
        $contenu = $this->lire();
        if (!isset($contenu[$cle])) {
            return;
        }
        if ($qte <= 0) {
            $this->retirer($cle);

            return;
        }

        $produit = $this->produitRepository->find($contenu[$cle]['produit']);
        if (null === $produit) {
            $this->retirer($cle);

            return;
        }

        $qte = min($qte, self::QTE_MAX);
        $this->verifierStock($produit, $this->qteAutresLignes($contenu, $produit->getId(), $cle) + $qte);

        $contenu[$cle]['qte'] = $qte;
        $this->ecrire($contenu);
    }

    public function retirer(string $cle): void
    {
        $contenu = $this->lire();
        unset($contenu[$cle]);
        $this->ecrire($contenu);
    }

    public function vider(): void
    {
        $this->ecrire([]);
    }

    /**
     * Lignes du panier avec leurs produits (une seule requête).
     * Les produits supprimés entre-temps sont retirés du panier.
     *
     * @return list<LignePanier>
     */
    public function getLignes(): array
    {
        $contenu = $this->lire();
        if ([] === $contenu) {
            return [];
        }

        $produits = [];
        foreach ($this->produitRepository->findBy(['id' => array_unique(array_column($contenu, 'produit'))]) as $produit) {
            $produits[$produit->getId()] = $produit;
        }

        $lignes = [];
        $nettoye = false;
        foreach ($contenu as $cle => $item) {
            if (!isset($produits[$item['produit']])) {
                unset($contenu[$cle]);
                $nettoye = true;
                continue;
            }
            $lignes[] = new LignePanier((string) $cle, $produits[$item['produit']], $item['taille'], $item['qte']);
        }

        if ($nettoye) {
            $this->ecrire($contenu);
        }

        return $lignes;
    }

    /**
     * @param list<LignePanier>|null $lignes
     */
    public function getTotal(?array $lignes = null): float
    {
        return round(array_sum(array_map(static fn (LignePanier $l): float => $l->getSousTotal(), $lignes ?? $this->getLignes())), 2);
    }

    /**
     * Nombre d'articles (pour la pastille du menu).
     * Ne démarre pas de session pour un visiteur qui n'en a pas encore.
     */
    public function getNombreArticles(): int
    {
        $request = $this->requestStack->getMainRequest();
        if (null === $request || !$request->hasSession() || (!$request->hasPreviousSession() && !$request->getSession()->isStarted())) {
            return 0;
        }

        return array_sum(array_column($this->lire(), 'qte'));
    }

    public function estVide(): bool
    {
        return [] === $this->lire();
    }

    public static function cle(int $produitId, ?string $taille): string
    {
        return null === $taille ? (string) $produitId : $produitId.'-'.$taille;
    }

    private function verifierTaille(Produit $produit, ?string $taille): ?string
    {
        $taille = null === $taille || '' === trim($taille) ? null : trim($taille);

        if (!$produit->aDesTailles()) {
            return null;
        }
        if (null === $taille) {
            throw new PanierException('Choisis une taille avant d’ajouter ce produit au panier.');
        }
        if (!\in_array($taille, $produit->getTailles(), true)) {
            throw new PanierException(\sprintf('La taille « %s » n’existe pas pour ce produit.', $taille));
        }

        return $taille;
    }

    private function verifierStock(Produit $produit, int $qteTotale): void
    {
        if (!$produit->estEnStock()) {
            throw new PanierException(\sprintf('« %s » est en rupture de stock.', $produit->getNomProduit()));
        }
        if ($qteTotale > $produit->getStock()) {
            throw new PanierException(\sprintf(
                'Il ne reste que %d exemplaire%s de « %s ».',
                $produit->getStock(),
                $produit->getStock() > 1 ? 's' : '',
                $produit->getNomProduit(),
            ));
        }
    }

    /** Quantité du même produit dans les autres lignes (autres tailles), pour vérifier le stock global. */
    private function qteAutresLignes(array $contenu, int $produitId, string $saufCle): int
    {
        $total = 0;
        foreach ($contenu as $cle => $item) {
            if ((string) $cle !== $saufCle && $item['produit'] === $produitId) {
                $total += $item['qte'];
            }
        }

        return $total;
    }

    /**
     * @return array<string, array{produit: int, taille: ?string, qte: int}>
     */
    private function lire(): array
    {
        $contenu = $this->requestStack->getSession()->get(self::CLE_SESSION, []);

        return \is_array($contenu) ? $contenu : [];
    }

    private function ecrire(array $contenu): void
    {
        $this->requestStack->getSession()->set(self::CLE_SESSION, $contenu);
    }
}
