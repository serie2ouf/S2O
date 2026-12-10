<?php

namespace App\Controller;

use App\Entity\Chapitre;
use App\Entity\Livre;
use App\Entity\NoterChapitres;
use App\Entity\Profil;
use App\Repository\ChapitreRepository;
use App\Repository\LivreRepository;
use App\Repository\NoterChapitresRepository;
use App\Repository\SerieRepository;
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
    public function index(LivreRepository $livreRepository, SerieRepository $serieRepository, NoteService $noteService): Response
    {
        $mangas = $livreRepository->findAvecNbChapitres();

        return $this->render('manga/index.html.twig', [
            'mangas' => $mangas,
            'stats' => $noteService->statsTousLivres(),
            'images' => $this->imagesDesMangas(array_column($mangas, 'livre'), $serieRepository),
        ]);
    }

    /** Tous les chapitres d'un manga (100 par page), avec leur note moyenne. */
    #[Route('/manga/{id}', name: 'app_manga_show', requirements: ['id' => '\d+'])]
    public function show(
        Livre $livre,
        ChapitreRepository $chapitreRepository,
        SerieRepository $serieRepository,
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
            'image' => $this->imagesDesMangas([$livre], $serieRepository)[$livre->getId()] ?? null,
            'total' => $total,
            'page' => $page,
            'nbPages' => $nbPages,
        ]);
    }

    /** Page d'un chapitre : sa note moyenne et le formulaire pour le noter. */
    #[Route('/chapitre/{id}', name: 'app_chapitre_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function chapitre(Chapitre $chapitre, NoteService $noteService, NoterChapitresRepository $noterChapitresRepository, SerieRepository $serieRepository): Response
    {
        $user = $this->getUser();
        $maNotation = $user instanceof Profil
            ? $noterChapitresRepository->findOneBy(['idChapitre' => $chapitre, 'idProfil' => $user])
            : null;
        $livre = $chapitre->getIdLivre();

        return $this->render('manga/chapitre.html.twig', [
            'chapitre' => $chapitre,
            'livre' => $livre,
            'stat' => $noteService->statsChapitres([$chapitre])[$chapitre->getId()] ?? null,
            'maNote' => $maNotation?->getNote(),
            'image' => $livre ? ($this->imagesDesMangas([$livre], $serieRepository)[$livre->getId()] ?? null) : null,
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
        $notation = $noterChapitresRepository->findOneBy(['idChapitre' => $chapitre, 'idProfil' => $profil])
            ?? (new NoterChapitres())->setIdChapitre($chapitre)->setIdProfil($profil);
        $notation->setNote($note);

        $em->persist($notation);
        $em->flush();

        $this->addFlash('success', \sprintf('Ta note de %d/10 pour le chapitre %d a été enregistrée.', $note, $chapitre->getNumChapitre()));

        return $retour;
    }

    /**
     * Les mangas n'ont pas d'image : on reprend l'affiche de la série du même nom
     * (« Dragon Ball » → « Dragon Ball Z », « Fullmetal Alchemist » → « … Brotherhood »).
     *
     * @param Livre[] $livres
     *
     * @return array<int, string> [livreId => nom du fichier image]
     */
    private function imagesDesMangas(array $livres, SerieRepository $serieRepository): array
    {
        $parNom = [];
        foreach ($serieRepository->findAll() as $serie) {
            if ($serie->getImageSerie()) {
                $parNom[mb_strtolower($serie->getNomSerie())] = $serie->getImageSerie();
            }
        }

        $images = [];
        foreach ($livres as $livre) {
            $titre = mb_strtolower($livre->getTitre());
            $image = $parNom[$titre] ?? null;
            if (null === $image) {
                foreach ($parNom as $nom => $fichier) {
                    if (str_starts_with($nom, $titre)) {
                        $image = $fichier;
                        break;
                    }
                }
            }
            if ($image) {
                $images[$livre->getId()] = $image;
            }
        }

        return $images;
    }
}
