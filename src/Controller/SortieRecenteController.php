<?php

namespace App\Controller;

use App\Repository\EpisodeRepository;
use App\Repository\GenreRepository;
use App\Service\NoteService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

/** « Dernières sorties » : tous les épisodes, du plus récent au plus ancien, filtrables par genre. */
final class SortieRecenteController extends AbstractController
{
    public const PAR_PAGE = 24;

    #[Route('/sortie', name: 'app_sortie_index')]
    public function index(
        EpisodeRepository $episodeRepository,
        GenreRepository $genreRepository,
        NoteService $noteService,
        #[MapQueryParameter(flags: \FILTER_NULL_ON_FAILURE)] ?int $genre = null,
        #[MapQueryParameter(flags: \FILTER_NULL_ON_FAILURE)] ?int $page = null,
    ): Response {
        $total = $episodeRepository->countSorties($genre);
        $nbPages = max(1, (int) ceil($total / self::PAR_PAGE));
        $page = min(max(1, $page ?? 1), $nbPages);

        $lesEpisodes = $episodeRepository->findDernieresSorties(self::PAR_PAGE, ($page - 1) * self::PAR_PAGE, $genre);

        return $this->render('sortie_recente/index.html.twig', [
            'lesEpisodes' => $lesEpisodes,
            'stats' => $noteService->statsEpisodes($lesEpisodes),
            'genres' => $genreRepository->findBy([], ['libGenre' => 'ASC']),
            'genreActif' => $genre,
            'page' => $page,
            'nbPages' => $nbPages,
            'total' => $total,
        ]);
    }
}
