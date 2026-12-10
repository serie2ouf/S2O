<?php

namespace App\Controller;

use App\Entity\Musique;
use App\Entity\NoterMusiques;
use App\Entity\Profil;
use App\Repository\MusiqueRepository;
use App\Repository\NoterMusiquesRepository;
use App\Repository\SerieRepository;
use App\Service\NoteService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class MusiqueController extends AbstractController
{
    #[Route('/musique', name: 'app_musique_index')]
    public function index(
        MusiqueRepository $musiqueRepository,
        SerieRepository $serieRepository,
        NoterMusiquesRepository $noterMusiquesRepository,
        #[MapQueryParameter(flags: \FILTER_NULL_ON_FAILURE)] ?int $serie = null,
    ): Response {
        $groupes = $musiqueRepository->findGroupeesParSerie($serie);

        $ids = [];
        foreach ($groupes as $groupe) {
            foreach ($groupe['musiques'] as $musique) {
                $ids[] = $musique->getId();
            }
        }

        $user = $this->getUser();

        return $this->render('musique/index.html.twig', [
            'groupes' => $groupes,
            'series' => $serieRepository->findAvecMusiques(),
            'serieActive' => $serie,
            'stats' => $noterMusiquesRepository->statsParMusique($ids),
            'mesNotes' => $user instanceof Profil ? $noterMusiquesRepository->notesDuProfil($user, $ids) : [],
        ]);
    }

    /** Page d'une musique : sa note moyenne et le formulaire pour la noter (comme un épisode ou un chapitre). */
    #[Route('/musique/{id}', name: 'app_musique_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Musique $musique, NoterMusiquesRepository $noterMusiquesRepository): Response
    {
        $user = $this->getUser();

        return $this->render('musique/show.html.twig', [
            'musique' => $musique,
            'stat' => $noterMusiquesRepository->statsParMusique([$musique->getId()])[$musique->getId()] ?? null,
            'maNote' => $user instanceof Profil ? ($noterMusiquesRepository->notesDuProfil($user, [$musique->getId()])[$musique->getId()] ?? null) : null,
            'noteMin' => NoteService::NOTE_MIN,
            'noteMax' => NoteService::NOTE_MAX,
        ]);
    }

    /** Enregistre (ou modifie) la note de l'utilisateur connecté pour une musique. */
    #[Route('/musique/{id}/noter', name: 'app_musique_noter', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function noter(Musique $musique, Request $request, NoterMusiquesRepository $noterMusiquesRepository, EntityManagerInterface $em): Response
    {
        $retour = $this->redirectToRoute('app_musique_show', ['id' => $musique->getId()]);

        if (!$this->isCsrfTokenValid('noter-musique-'.$musique->getId(), $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Formulaire expiré, merci de réessayer.');

            return $retour;
        }

        $note = NoteService::validerNote($request->request->get('note'));
        if (null === $note) {
            $this->addFlash('danger', \sprintf('La note doit être un nombre entier entre %d et %d.', NoteService::NOTE_MIN, NoteService::NOTE_MAX));

            return $retour;
        }

        /** @var Profil $profil */
        $profil = $this->getUser();
        $message = \sprintf('Ta note de %d/10 pour « %s » a été enregistrée.', $note, $musique->getNomMusique());

        // EntityManager vidé : seule la note est enregistrée (voir SerieController::noter).
        $musiqueId = $musique->getId();
        $profilId = $profil->getId();
        $em->clear();

        $notation = $noterMusiquesRepository->findOneBy(['idMusique' => $musiqueId, 'idProfil' => $profilId])
            ?? (new NoterMusiques())
                ->setIdMusique($em->getReference(Musique::class, $musiqueId))
                ->setIdProfil($em->getReference(Profil::class, $profilId));
        $notation->setNote($note);

        $em->persist($notation);
        $em->flush();

        $this->addFlash('success', $message);

        return $retour;
    }
}
