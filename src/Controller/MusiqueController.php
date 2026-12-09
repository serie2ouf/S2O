<?php

namespace App\Controller;

use App\Repository\MusiqueRepository;
use App\Repository\SerieRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

final class MusiqueController extends AbstractController
{
    #[Route('/musique', name: 'app_musique_index')]
    public function index(MusiqueRepository $musiqueRepository, SerieRepository $serieRepository, #[MapQueryParameter(flags: \FILTER_NULL_ON_FAILURE)] ?int $serie = null): Response
    {
        return $this->render('musique/index.html.twig', [
            'groupes' => $musiqueRepository->findGroupeesParSerie($serie),
            'series' => $serieRepository->findAvecMusiques(),
            'serieActive' => $serie,
        ]);
    }
}
