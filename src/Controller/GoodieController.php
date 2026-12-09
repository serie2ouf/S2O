<?php

namespace App\Controller;

use App\Entity\Produit;
use App\Repository\CategorieRepository;
use App\Repository\ProduitRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

final class GoodieController extends AbstractController
{
    #[Route('/goodies', name: 'app_goodie_index', methods: ['GET'])]
    public function index(
        ProduitRepository $produitRepository,
        CategorieRepository $categorieRepository,
        #[MapQueryParameter(flags: \FILTER_NULL_ON_FAILURE)] ?int $categorie = null,
    ): Response {
        return $this->render('goodie/index.html.twig', [
            'produits' => $produitRepository->findCatalogue($categorie),
            'categories' => $categorieRepository->findBy([], ['libCategorie' => 'ASC']),
            'categorieActive' => $categorie,
        ]);
    }

    /** Fiche détaillée d'un goodie, avec le bouton d'ajout au panier. */
    #[Route('/goodie/{id}', name: 'app_goodie_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Produit $produit, ProduitRepository $produitRepository): Response
    {
        return $this->render('goodie/show.html.twig', [
            'produit' => $produit,
            'similaires' => $produitRepository->findSimilaires($produit, 4),
        ]);
    }
}
