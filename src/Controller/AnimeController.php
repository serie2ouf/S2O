<?php

namespace App\Controller;

use App\Repository\GenreRepository;
use App\Repository\SerieRepository;
use App\Service\NoteService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

/** Toutes les séries animées : un clic ouvre la série, puis un épisode pour le noter. */
final class AnimeController extends AbstractController
{
    #[Route('/anime', name: 'app_anime_index')]
    public function index(
        SerieRepository $serieRepository,
        GenreRepository $genreRepository,
        NoteService $noteService,
        #[MapQueryParameter(flags: \FILTER_NULL_ON_FAILURE)] ?int $genre = null,
    ): Response {
        $qb = $serieRepository->createQueryBuilder('s')->orderBy('s.nomSerie', 'ASC');
        if (null !== $genre) {
            $qb->andWhere(':genre MEMBER OF s.genres')->setParameter('genre', $genre);
        }

        return $this->render('anime/index.html.twig', [
            'series' => $qb->getQuery()->getResult(),
            'stats' => $noteService->statsToutesSeries(),
            'genres' => $genreRepository->findBy([], ['libGenre' => 'ASC']),
            'genreActif' => $genre,
        ]);
    }
}
