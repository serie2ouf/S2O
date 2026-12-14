<?php

namespace App\Controller;

use App\Entity\Episode;
use App\Entity\NoterEpisodes;
use App\Entity\Profil;
use App\Entity\Serie;
use App\Repository\CommentaireRepository;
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
    public const NOTE_MIN = NoteService::NOTE_MIN;
    public const NOTE_MAX = NoteService::NOTE_MAX;

    /** Toutes les notes d'une série, épisode par épisode, rangées par saison. */
    #[Route('/serie/{id}', name: 'app_serie_show', requirements: ['id' => '\d+'])]
    public function show(Serie $serie, NoteService $noteService, NoterEpisodesRepository $noterEpisodesRepository, CommentaireRepository $commentaireRepository): Response
    {
        $user = $this->getUser();
        $saisonsIds = array_map(static fn ($saison) => $saison->getId(), $serie->getSaisons()->toArray());

        return $this->render('serie/show.html.twig', [
            'serie' => $serie,
            'stats' => $noteService->statsSerie($serie),
            'mesNotes' => $user instanceof Profil
                ? $noterEpisodesRepository->notesDuProfilPourSerie($user, $serie->getId())
                : [],
            'commentairesSaisons' => $commentaireRepository->pourPlusieurs('saison', $saisonsIds),
            'noteMin' => self::NOTE_MIN,
            'noteMax' => self::NOTE_MAX,
        ]);
    }

    /** Page d'un épisode : sa note moyenne et le formulaire pour le noter. */
    #[Route('/episode/{id}', name: 'app_episode_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function episode(Episode $episode, NoteService $noteService, NoterEpisodesRepository $noterEpisodesRepository, CommentaireRepository $commentaireRepository): Response
    {
        $user = $this->getUser();
        $maNotation = $user instanceof Profil
            ? $noterEpisodesRepository->findOneBy(['idEpisode' => $episode, 'idProfil' => $user])
            : null;

        return $this->render('serie/episode.html.twig', [
            'episode' => $episode,
            'stat' => $noteService->statsEpisodes([$episode])[$episode->getId()] ?? null,
            'maNote' => $maNotation?->getNote(),
            'commentaires' => $commentaireRepository->pour('episode', $episode->getId()),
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

        // Retour sur la page d'où vient le formulaire : celle de l'épisode ou celle de la série.
        $retour = 'episode' === $request->request->getString('_retour')
            ? $this->redirectToRoute('app_episode_show', ['id' => $episode->getId()])
            : $this->redirectToRoute('app_serie_show', [
                'id' => $saison->getIdSerie()->getId(),
                '_fragment' => 'saison-'.$saison->getId(),
            ]);

        if (!$this->isCsrfTokenValid('noter-episode-'.$episode->getId(), $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Formulaire expiré, merci de réessayer.');

            return $retour;
        }

        $note = NoteService::validerNote($request->request->get('note'));
        if (null === $note) {
            $this->addFlash('danger', \sprintf('La note doit être un nombre entier entre %d et %d.', self::NOTE_MIN, self::NOTE_MAX));

            return $retour;
        }

        /** @var Profil $profil */
        $profil = $this->getUser();
        $message = \sprintf('Ta note de %d/10 pour l\'épisode %d a été enregistrée.', $note, $episode->getNumEpisode());

        // On repart d'un EntityManager vide : seule la note est enregistrée.
        // Sans ça, Doctrine ORM 3.7 (objets paresseux de PHP 8.4) pouvait vouloir réécrire la saison
        // de l'épisode avec des valeurs vides (« Cannot insert the value NULL into column date_saison »).
        $episodeId = $episode->getId();
        $profilId = $profil->getId();
        $em->clear();

        $notation = $noterEpisodesRepository->findOneBy(['idEpisode' => $episodeId, 'idProfil' => $profilId])
            ?? (new NoterEpisodes())
                ->setIdEpisode($em->getReference(Episode::class, $episodeId))
                ->setIdProfil($em->getReference(Profil::class, $profilId));
        $notation->setNote($note);

        $em->persist($notation);
        $em->flush();

        $this->addFlash('success', $message);

        return $retour;
    }
}
