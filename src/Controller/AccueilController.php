<?php

namespace App\Controller;

use App\Repository\EpisodeRepository;
use App\Repository\ProduitRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AccueilController extends AbstractController
{
    #[Route('/', name: 'app_accueil_index')]
    public function index(EpisodeRepository $episodeRepository, ProduitRepository $produitRepository): Response
    {
        $lesProduits = $produitRepository->findAll();
        $lesEpisodes = $episodeRepository->findAll();
        
        #dd($lesProduits);

        return $this->render('accueil/index.html.twig', [
            'lesEpisodes' => $lesEpisodes,
            'lesProduits' => $lesProduits,
        ]);
    }
}
