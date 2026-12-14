<?php

namespace App\Controller;

use App\Entity\NoterEpisodes;
use App\Entity\Profil;
use App\Entity\Favori;
use App\Repository\AmitieRepository;
use App\Repository\CommandeRepository;
use App\Repository\FavoriRepository;
use App\Repository\NoterChapitresRepository;
use App\Repository\NoterEpisodesRepository;
use App\Repository\NoterMusiquesRepository;
use App\Repository\ProfilRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Page « Mon profil » de l'utilisateur connecté : ses infos, ses notes, ses commandes. */
#[Route('/profil')]
#[IsGranted('ROLE_USER')]
final class ProfilController extends AbstractController
{
    public const NOM_MIN = 3;
    public const NOM_MAX = 30;

    #[Route('', name: 'app_profil_index', methods: ['GET'])]
    public function index(
        NoterEpisodesRepository $noterEpisodesRepository,
        NoterChapitresRepository $noterChapitresRepository,
        NoterMusiquesRepository $noterMusiquesRepository,
        CommandeRepository $commandeRepository,
        FavoriRepository $favoriRepository,
        AmitieRepository $amitieRepository,
    ): Response {
        /** @var Profil $profil */
        $profil = $this->getUser();

        $dernieresNotes = $noterEpisodesRepository->createQueryBuilder('n')
            ->addSelect('e', 'sa', 's')
            ->innerJoin('n.idEpisode', 'e')
            ->innerJoin('e.idSaison', 'sa')
            ->innerJoin('sa.idSerie', 's')
            ->andWhere('n.idProfil = :profil')
            ->setParameter('profil', $profil)
            ->orderBy('n.id', 'DESC')
            ->setMaxResults(8)
            ->getQuery()
            ->getResult();

        return $this->render('profil/index.html.twig', [
            'profil' => $profil,
            'nbNotesEpisodes' => $noterEpisodesRepository->count(['idProfil' => $profil]),
            'nbNotesChapitres' => $noterChapitresRepository->count(['idProfil' => $profil]),
            'nbNotesMusiques' => $noterMusiquesRepository->count(['idProfil' => $profil]),
            'dernieresNotes' => $dernieresNotes,
            'commandes' => \array_slice($commandeRepository->findDuProfil($profil), 0, 5),
            'favoris' => $favoriRepository->duProfil($profil->getId()),
            'favorisMax' => Favori::MAX_PAR_TYPE,
            'favorisLibelles' => Favori::LIBELLES,
            'nbAmis' => \count($amitieRepository->acceptees($profil->getId())),
            'nbDemandesRecues' => $amitieRepository->nbDemandesRecues($profil->getId()),
            'nomMin' => self::NOM_MIN,
            'nomMax' => self::NOM_MAX,
        ]);
    }

    /** Changer son nom d'utilisateur (3 à 30 caractères, pas déjà pris). */
    #[Route('/nom', name: 'app_profil_nom', methods: ['POST'])]
    public function changerNom(Request $request, ProfilRepository $profilRepository, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('profil-nom', $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Formulaire expiré, merci de réessayer.');

            return $this->redirectToRoute('app_profil_index');
        }

        /** @var Profil $profil */
        $profil = $this->getUser();
        $nom = trim($request->request->getString('nomUtilisateur'));
        $longueur = mb_strlen($nom);

        if ($longueur < self::NOM_MIN || $longueur > self::NOM_MAX) {
            $this->addFlash('danger', \sprintf('Ton nom doit faire entre %d et %d caractères.', self::NOM_MIN, self::NOM_MAX));
        } elseif (($autre = $profilRepository->findOneBy(['nomUtilisateur' => $nom])) && $autre->getId() !== $profil->getId()) {
            $this->addFlash('danger', 'Ce nom est déjà pris, choisis-en un autre.');
        } else {
            $profil->setNomUtilisateur($nom);
            $em->flush();
            $this->addFlash('success', 'Ton nom a été mis à jour.');
        }

        return $this->redirectToRoute('app_profil_index');
    }
}
