<?php

namespace App\Controller;

use App\Entity\Profil;
use App\Repository\AmitieRepository;
use App\Repository\MessageRepository;
use App\Repository\ProfilRepository;
use App\Service\AmitieService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Page « Mes amis » : liste des amis, demandes reçues / envoyées, recherche par pseudo. */
#[Route('/amis')]
#[IsGranted('ROLE_USER')]
final class AmiController extends AbstractController
{
    public const RECHERCHE_MIN = 2;

    #[Route('', name: 'app_amis_index', methods: ['GET'])]
    public function index(
        Request $request,
        AmitieRepository $amitieRepository,
        MessageRepository $messageRepository,
        ProfilRepository $profilRepository,
    ): Response {
        /** @var Profil $moi */
        $moi = $this->getUser();
        $moiId = $moi->getId();

        // Amis, triés : d'abord ceux qui ont des messages non lus, puis par dernier message.
        $resume = $messageRepository->resumeParCorrespondant($moiId);
        $amis = [];
        foreach ($amitieRepository->acceptees($moiId) as $amitie) {
            $ami = $amitie->getAutre($moiId);
            $amis[] = [
                'profil' => $ami,
                'amitie' => $amitie,
                'nonLus' => $resume[$ami->getId()]['nonLus'] ?? 0,
                'dernier' => $resume[$ami->getId()]['dernier'] ?? null,
            ];
        }
        usort($amis, static fn (array $a, array $b) => [$b['nonLus'] > 0, $b['dernier']] <=> [$a['nonLus'] > 0, $a['dernier']]);

        // Recherche par pseudo (les caractères spéciaux du LIKE sont retirés).
        $recherche = trim($request->query->getString('q'));
        $resultats = [];
        $etats = [];
        if (mb_strlen($recherche) >= self::RECHERCHE_MIN) {
            $resultats = $profilRepository->createQueryBuilder('p')
                ->andWhere('LOWER(p.nomUtilisateur) LIKE :q')
                ->andWhere('p.id <> :moi')
                ->andWhere('p.statut <> :banni')
                ->setParameter('q', '%'.mb_strtolower(str_replace(['%', '_', '[', ']'], '', $recherche)).'%')
                ->setParameter('moi', $moiId)
                ->setParameter('banni', Profil::STATUT_BANNI)
                ->orderBy('p.nomUtilisateur', 'ASC')
                ->setMaxResults(10)
                ->getQuery()
                ->getResult();
            $etats = $amitieRepository->etatsAvec($moiId, array_map(static fn (Profil $p) => $p->getId(), $resultats));
        }

        return $this->render('ami/index.html.twig', [
            'amis' => $amis,
            'demandesRecues' => $amitieRepository->demandesRecues($moiId),
            'demandesEnvoyees' => $amitieRepository->demandesEnvoyees($moiId),
            'recherche' => $recherche,
            'resultats' => $resultats,
            'etats' => $etats,
            'rechercheMin' => self::RECHERCHE_MIN,
        ]);
    }

    #[Route('/demander/{id}', name: 'app_amis_demander', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function demander(int $id, Request $request, AmitieService $amitieService): Response
    {
        return $this->agir($request, 'amis-demander-'.$id, fn (int $moi) => $amitieService->demander($moi, $id));
    }

    #[Route('/{id}/accepter', name: 'app_amis_accepter', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function accepter(int $id, Request $request, AmitieService $amitieService): Response
    {
        return $this->agir($request, 'amis-amitie-'.$id, fn (int $moi) => $amitieService->accepter($id, $moi));
    }

    /** Refuser, annuler ou retirer un ami. */
    #[Route('/{id}/supprimer', name: 'app_amis_supprimer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function supprimer(int $id, Request $request, AmitieService $amitieService): Response
    {
        return $this->agir($request, 'amis-amitie-'.$id, fn (int $moi) => $amitieService->supprimer($id, $moi));
    }

    /** Vérifie le jeton CSRF, lance l'action, affiche le message et revient sur la page des amis. */
    private function agir(Request $request, string $jeton, callable $action): Response
    {
        if (!$this->isCsrfTokenValid($jeton, $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Formulaire expiré, merci de réessayer.');
        } else {
            /** @var Profil $moi */
            $moi = $this->getUser();
            try {
                $this->addFlash('success', $action($moi->getId()));
            } catch (\DomainException $e) {
                $this->addFlash('warning', $e->getMessage());
            }
        }

        $q = $request->request->getString('_q');

        return $this->redirectToRoute('app_amis_index', '' !== $q ? ['q' => $q] : []);
    }
}
