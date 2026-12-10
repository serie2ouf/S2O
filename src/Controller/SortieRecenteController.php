<?php

namespace App\Controller;

use App\Repository\GenreRepository;
use App\Service\SortieService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

/** « Dernières sorties » : épisodes et chapitres, du plus récent au plus ancien, filtrables par genre. */
final class SortieRecenteController extends AbstractController
{
    public const PAR_PAGE = 24;

    #[Route('/sortie', name: 'app_sortie_index')]
    public function index(
        SortieService $sortieService,
        GenreRepository $genreRepository,
        #[MapQueryParameter(flags: \FILTER_NULL_ON_FAILURE)] ?int $genre = null,
        #[MapQueryParameter(flags: \FILTER_NULL_ON_FAILURE)] ?int $page = null,
    ): Response {
        return $this->render('sortie_recente/index.html.twig', $sortieService->page($page ?? 1, self::PAR_PAGE, $genre) + [
            'genres' => $genreRepository->findBy([], ['libGenre' => 'ASC']),
            'genreActif' => $genre,
        ]);
    }
}
