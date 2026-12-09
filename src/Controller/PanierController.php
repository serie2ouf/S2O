<?php

namespace App\Controller;

use App\Entity\Produit;
use App\Entity\Profil;
use App\Panier\CommandeService;
use App\Panier\PanierException;
use App\Panier\PanierService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

#[Route('/panier')]
final class PanierController extends AbstractController
{
    use TargetPathTrait;

    public function __construct(private readonly PanierService $panier)
    {
    }

    #[Route('', name: 'app_panier_index', methods: ['GET'])]
    public function index(): Response
    {
        $lignes = $this->panier->getLignes();

        return $this->render('panier/index.html.twig', [
            'lignes' => $lignes,
            'total' => $this->panier->getTotal($lignes),
        ]);
    }

    /** Bouton « Ajouter au panier » de la fiche goodie : ajoute puis envoie vers le panier. */
    #[Route('/ajouter/{id}', name: 'app_panier_ajouter', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function ajouter(Produit $produit, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('panier-ajouter-'.$produit->getId(), $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Formulaire expiré, merci de réessayer.');

            return $this->redirectToRoute('app_goodie_show', ['id' => $produit->getId()]);
        }

        try {
            $this->panier->ajouter($produit, max(1, $request->request->getInt('qte', 1)), $request->request->get('taille'));
        } catch (PanierException $e) {
            $this->addFlash('danger', $e->getMessage());

            return $this->redirectToRoute('app_goodie_show', ['id' => $produit->getId()]);
        }

        $this->addFlash('success', \sprintf('« %s » a été ajouté à ton panier.', $produit->getNomProduit()));

        return $this->redirectToRoute('app_panier_index');
    }

    #[Route('/modifier/{cle}', name: 'app_panier_modifier', requirements: ['cle' => '[^/]+'], methods: ['POST'])]
    public function modifier(string $cle, Request $request): Response
    {
        if ($this->isCsrfTokenValid('panier', $request->request->getString('_token'))) {
            try {
                $this->panier->modifier($cle, $request->request->getInt('qte'));
            } catch (PanierException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_panier_index');
    }

    #[Route('/retirer/{cle}', name: 'app_panier_retirer', requirements: ['cle' => '[^/]+'], methods: ['POST'])]
    public function retirer(string $cle, Request $request): Response
    {
        if ($this->isCsrfTokenValid('panier', $request->request->getString('_token'))) {
            $this->panier->retirer($cle);
        }

        return $this->redirectToRoute('app_panier_index');
    }

    #[Route('/vider', name: 'app_panier_vider', methods: ['POST'])]
    public function vider(Request $request): Response
    {
        if ($this->isCsrfTokenValid('panier', $request->request->getString('_token'))) {
            $this->panier->vider();
            $this->addFlash('success', 'Ton panier a été vidé.');
        }

        return $this->redirectToRoute('app_panier_index');
    }

    /** Pour un visiteur : on mémorise « revenir au panier » puis on l'envoie se connecter. */
    #[Route('/connexion', name: 'app_panier_connexion', methods: ['GET'])]
    public function connexion(Request $request): Response
    {
        $this->saveTargetPath($request->getSession(), 'main', $this->generateUrl('app_panier_index'));

        return $this->redirectToRoute('app_login');
    }

    #[Route('/valider', name: 'app_panier_valider', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function valider(Request $request, CommandeService $commandeService): Response
    {
        if (!$this->isCsrfTokenValid('panier-valider', $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Formulaire expiré, merci de réessayer.');

            return $this->redirectToRoute('app_panier_index');
        }

        /** @var Profil $profil */
        $profil = $this->getUser();

        try {
            $commande = $commandeService->valider($profil);
        } catch (PanierException $e) {
            $this->addFlash('danger', $e->getMessage());

            return $this->redirectToRoute('app_panier_index');
        }

        $this->addFlash('success', \sprintf('Merci ! Ta commande n°%d est enregistrée.', $commande->getId()));

        return $this->redirectToRoute('app_commande_show', ['id' => $commande->getId()]);
    }
}
