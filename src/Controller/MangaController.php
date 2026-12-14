<?php

namespace App\Controller;

use App\Entity\Chapitre;
use App\Entity\Livre;
use App\Entity\NoterChapitres;
use App\Entity\Profil;
use App\Repository\ChapitreRepository;
use App\Repository\CommentaireRepository;
use App\Repository\LivreRepository;
use App\Repository\NoterChapitresRepository;
use App\Service\MangaImageService;
use App\Service\NoteService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Mangas : liste → chapitres d'un manga → page d'un chapitre pour le noter. */
final class MangaController extends AbstractController
{
    public const CHAPITRES_PAR_PAGE = 100;

    #[Route('/manga', name: 'app_manga_index')]
    public function index(LivreRepository $livreRepository, MangaImageService $mangaImages, NoteService $noteService): Response
    {
        // Le manga dont le dernier chapitre est le plus récent apparaît en premier.
        $mangas = $livreRepository->findAvecNbChapitres();

        return $this->render('manga/index.html.twig', [
            'mangas' => $mangas,
            'stats' => $noteService->statsTousLivres(),
            'images' => $mangaImages->pour(array_column($mangas, 'livre')),
        ]);
    }

    /** Tous les chapitres d'un manga (100 par page, du plus récent au plus ancien), avec leur note moyenne. */
    #[Route('/manga/{id}', name: 'app_manga_show', requirements: ['id' => '\d+'])]
    public function show(
        Livre $livre,
        ChapitreRepository $chapitreRepository,
        MangaImageService $mangaImages,
        NoteService $noteService,
        NoterChapitresRepository $noterChapitresRepository,
        #[MapQueryParameter(flags: \FILTER_NULL_ON_FAILURE)] ?int $page = null,
    ): Response {
        $total = $chapitreRepository->countDuLivre($livre->getId());
        $nbPages = max(1, (int) ceil($total / self::CHAPITRES_PAR_PAGE));
        $page = min(max(1, $page ?? 1), $nbPages);
        $chapitres = $chapitreRepository->findPageDuLivre($livre->getId(), ($page - 1) * self::CHAPITRES_PAR_PAGE, self::CHAPITRES_PAR_PAGE);
        $user = $this->getUser();

        return $this->render('manga/show.html.twig', [
            'livre' => $livre,
            'chapitres' => $chapitres,
            'stats' => $noteService->statsChapitres($chapitres),
            'statLivre' => $noteService->statsLivre($livre->getId()),
            'mesNotes' => $user instanceof Profil ? $noterChapitresRepository->notesDuProfilPourLivre($user, $livre->getId()) : [],
            'image' => $mangaImages->image($livre),
            'total' => $total,
            'page' => $page,
            'nbPages' => $nbPages,
        ]);
    }

    /** Page d'un chapitre : sa note moyenne et le formulaire pour le noter. */
    #[Route('/chapitre/{id}', name: 'app_chapitre_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function chapitre(Chapitre $chapitre, NoteService $noteService, NoterChapitresRepository $noterChapitresRepository, ChapitreRepository $chapitreRepository, MangaImageService $mangaImages, CommentaireRepository $commentaireRepository): Response
    {
        $user = $this->getUser();
        $maNotation = $user instanceof Profil
            ? $noterChapitresRepository->findOneBy(['idChapitre' => $chapitre, 'idProfil' => $user])
            : null;
        $livre = $chapitre->getIdLivre();
        // Page de la liste où se trouve ce chapitre (liste du plus récent au plus ancien, chapitres numérotés 1..N).
        $pageDuChapitre = $livre
            ? max(1, intdiv(max(0, $chapitreRepository->countDuLivre($livre->getId()) - $chapitre->getNumChapitre()), self::CHAPITRES_PAR_PAGE) + 1)
            : 1;

        return $this->render('manga/chapitre.html.twig', [
            'chapitre' => $chapitre,
            'livre' => $livre,
            'stat' => $noteService->statsChapitres([$chapitre])[$chapitre->getId()] ?? null,
            'maNote' => $maNotation?->getNote(),
            'image' => $livre ? $mangaImages->image($livre) : null,
            'pageDuChapitre' => $pageDuChapitre,
            'commentaires' => $commentaireRepository->pour('chapitre', $chapitre->getId()),
            'noteMin' => SerieController::NOTE_MIN,
            'noteMax' => SerieController::NOTE_MAX,
        ]);
    }

    /** Enregistre (ou modifie) la note de l'utilisateur connecté pour un chapitre. */
    #[Route('/chapitre/{id}/noter', name: 'app_chapitre_noter', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function noter(Chapitre $chapitre, Request $request, NoterChapitresRepository $noterChapitresRepository, EntityManagerInterface $em): Response
    {
        $retour = $this->redirectToRoute('app_chapitre_show', ['id' => $chapitre->getId()]);

        if (!$this->isCsrfTokenValid('noter-chapitre-'.$chapitre->getId(), $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Formulaire expiré, merci de réessayer.');

            return $retour;
        }

        $note = filter_var($request->request->get('note'), \FILTER_VALIDATE_INT, [
            'options' => ['min_range' => SerieController::NOTE_MIN, 'max_range' => SerieController::NOTE_MAX],
        ]);
        if (false === $note) {
            $this->addFlash('danger', 'La note doit être un nombre entier entre 0 et 10.');

            return $retour;
        }

        /** @var Profil $profil */
        $profil = $this->getUser();
        $message = \sprintf('Ta note de %d/10 pour le chapitre %d a été enregistrée.', $note, $chapitre->getNumChapitre());

        // EntityManager vidé : seule la note est enregistrée (voir SerieController::noter).
        $chapitreId = $chapitre->getId();
        $profilId = $profil->getId();
        $em->clear();

        $notation = $noterChapitresRepository->findOneBy(['idChapitre' => $chapitreId, 'idProfil' => $profilId])
            ?? (new NoterChapitres())
                ->setIdChapitre($em->getReference(Chapitre::class, $chapitreId))
                ->setIdProfil($em->getReference(Profil::class, $profilId));
        $notation->setNote($note);

        $em->persist($notation);
        $em->flush();

        $this->addFlash('success', $message);

        return $retour;
    }
}
