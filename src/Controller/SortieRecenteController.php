<?php

namespace App\Controller;

use App\Repository\EpisodeRepository;
use App\Service\NoteService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class SortieRecenteController extends AbstractController
{
    #[Route('/sortie', name: 'app_sortie_index')]
    public function index(EpisodeRepository $episodeRepository, NoteService $noteService): Response
    {
        $lesEpisodes = $episodeRepository->findDernieresSorties(20);

        return $this->render('sortie_recente/index.html.twig', [
            'lesEpisodes' => $lesEpisodes,
            'stats' => $noteService->statsEpisodes($lesEpisodes),
        ]);
    }
}
