<?php

namespace App\Controller;

use App\Entity\Profil;
use App\Service\FavoriService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Bouton cœur : ajoute ou retire une série, saison, un épisode, chapitre, personnage ou une musique des favoris (3 max par type). */
#[IsGranted('ROLE_USER')]
final class FavoriController extends AbstractController
{
    #[Route('/favori/{type}/{id}', name: 'app_favori_basculer', requirements: ['type' => 'serie|saison|episode|chapitre|personnage|musique', 'id' => '\d+'], methods: ['POST'])]
    public function basculer(string $type, int $id, Request $request, FavoriService $favoriService): Response
    {
        if (!$this->isCsrfTokenValid('favori-'.$type.'-'.$id, $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Formulaire expiré, merci de réessayer.');
        } else {
            /** @var Profil $moi */
            $moi = $this->getUser();
            try {
                $this->addFlash('success', $favoriService->basculer($moi->getId(), $type, $id));
            } catch (\DomainException $e) {
                $this->addFlash('warning', $e->getMessage());
            }
        }

        // Retour sur la page d'origine (chemin interne uniquement, jamais une URL externe).
        $retour = $request->request->getString('_retour');
        if (!str_starts_with($retour, '/') || str_starts_with($retour, '//') || str_contains($retour, '\\')) {
            $retour = $this->generateUrl('app_profil_index');
        }

        return $this->redirect($retour);
    }
}
