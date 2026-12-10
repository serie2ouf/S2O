<?php

namespace App\Controller;

use App\Repository\ProduitRepository;
use App\Service\SortieService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AccueilController extends AbstractController
{
    #[Route('/', name: 'app_accueil_index')]
    public function index(SortieService $sortieService, ProduitRepository $produitRepository): Response
    {
        return $this->render('accueil/index.html.twig', $sortieService->page(1, 20) + [
            'lesProduits' => $produitRepository->findCatalogue(),
        ]);
    }
}
