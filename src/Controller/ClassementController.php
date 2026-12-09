<?php

namespace App\Controller;

use App\Repository\GenreRepository;
use App\Service\NoteService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

final class ClassementController extends AbstractController
{
    #[Route('/classement', name: 'app_classement_index')]
    public function index(NoteService $noteService, GenreRepository $genreRepository, #[MapQueryParameter(flags: \FILTER_NULL_ON_FAILURE)] ?int $genre = null): Response
    {
        return $this->render('classement/index.html.twig', [
            'classement' => $noteService->classement($genre, 20),
            'genres' => $genreRepository->findBy([], ['libGenre' => 'ASC']),
            'genreActif' => $genre,
        ]);
    }
}
