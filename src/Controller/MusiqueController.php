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
            'noteMin' => NoteService::NOTE_MIN,
            'noteMax' => NoteService::NOTE_MAX,
        ]);
    }

    /** Enregistre (ou modifie) la note de l'utilisateur connecté pour une musique. */
    #[Route('/musique/{id}/noter', name: 'app_musique_noter', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function noter(Musique $musique, Request $request, NoterMusiquesRepository $noterMusiquesRepository, EntityManagerInterface $em): Response
    {
        $retour = $this->redirectToRoute('app_musique_index', array_filter([
            'serie' => $request->request->getInt('serie') ?: null,
            '_fragment' => 'musique-'.$musique->getId(),
        ]));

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
        $notation = $noterMusiquesRepository->findOneBy(['idMusique' => $musique, 'idProfil' => $profil])
            ?? (new NoterMusiques())->setIdMusique($musique)->setIdProfil($profil);
        $notation->setNote($note);

        $em->persist($notation);
        $em->flush();

        $this->addFlash('success', \sprintf('Ta note de %d/10 pour « %s » a été enregistrée.', $note, $musique->getNomMusique()));

        return $retour;
    }
}
