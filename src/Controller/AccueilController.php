<?php

namespace App\Controller;

use App\Repository\EpisodeRepository;
use App\Repository\ProduitRepository;
use App\Service\NoteService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AccueilController extends AbstractController
{
    #[Route('/', name: 'app_accueil_index')]
    public function index(EpisodeRepository $episodeRepository, ProduitRepository $produitRepository, NoteService $noteService): Response
    {
        $lesEpisodes = $episodeRepository->findDernieresSorties(20);

        return $this->render('accueil/index.html.twig', [
            'lesEpisodes' => $lesEpisodes,
            'stats' => $noteService->statsEpisodes($lesEpisodes),
            'lesProduits' => $produitRepository->findAll(),
        ]);
    }
}
