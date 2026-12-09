<?php

namespace App\Controller;

use App\Entity\Episode;
use App\Entity\NoterEpisodes;
use App\Entity\Profil;
use App\Entity\Serie;
use App\Repository\NoterEpisodesRepository;
use App\Service\NoteService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class SerieController extends AbstractController
{
    public const NOTE_MIN = 0;
    public const NOTE_MAX = 10;

    /** Toutes les notes d'une série, épisode par épisode, rangées par saison. */
    #[Route('/serie/{id}', name: 'app_serie_show', requirements: ['id' => '\d+'])]
    public function show(Serie $serie, NoteService $noteService, NoterEpisodesRepository $noterEpisodesRepository): Response
    {
        $user = $this->getUser();

        return $this->render('serie/show.html.twig', [
            'serie' => $serie,
            'stats' => $noteService->statsSerie($serie),
            'mesNotes' => $user instanceof Profil
                ? $noterEpisodesRepository->notesDuProfilPourSerie($user, $serie->getId())
                : [],
            'noteMin' => self::NOTE_MIN,
            'noteMax' => self::NOTE_MAX,
        ]);
    }

    /** Enregistre (ou modifie) la note de l'utilisateur connecté pour un épisode. */
    #[Route('/episode/{id}/noter', name: 'app_episode_noter', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function noter(Episode $episode, Request $request, NoterEpisodesRepository $noterEpisodesRepository, EntityManagerInterface $em): Response
    {
        $saison = $episode->getIdSaison();
        if (null === $saison?->getIdSerie()) {
            throw $this->createNotFoundException('Épisode rattaché à aucune série.');
        }

        $retour = $this->redirectToRoute('app_serie_show', [
            'id' => $saison->getIdSerie()->getId(),
            '_fragment' => 'saison-'.$saison->getId(),
        ]);

        if (!$this->isCsrfTokenValid('noter-episode-'.$episode->getId(), $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Formulaire expiré, merci de réessayer.');

            return $retour;
        }

        $note = filter_var($request->request->get('note'), \FILTER_VALIDATE_INT, [
            'options' => ['min_range' => self::NOTE_MIN, 'max_range' => self::NOTE_MAX],
        ]);
        if (false === $note) {
            $this->addFlash('danger', \sprintf('La note doit être un nombre entier entre %d et %d.', self::NOTE_MIN, self::NOTE_MAX));

            return $retour;
        }

        /** @var Profil $profil */
        $profil = $this->getUser();
        $notation = $noterEpisodesRepository->findOneBy(['idEpisode' => $episode, 'idProfil' => $profil])
            ?? (new NoterEpisodes())->setIdEpisode($episode)->setIdProfil($profil);
        $notation->setNote($note);

        $em->persist($notation);
        $em->flush();

        $this->addFlash('success', \sprintf('Ta note de %d/10 pour l\'épisode %d a été enregistrée.', $note, $episode->getNumEpisode()));

        return $retour;
    }
}
