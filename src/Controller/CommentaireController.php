<?php

namespace App\Controller;

use App\Entity\Commentaire;
use App\Entity\Profil;
use App\Entity\Saison;
use App\Repository\CommentaireRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Commentaires sur un épisode, un chapitre ou une saison. */
#[IsGranted('ROLE_USER')]
final class CommentaireController extends AbstractController
{
    #[Route('/commentaire/{type}/{id}', name: 'app_commentaire_ajouter', requirements: ['type' => 'episode|chapitre|saison', 'id' => '\d+'], methods: ['POST'])]
    public function ajouter(string $type, int $id, Request $request, EntityManagerInterface $em): Response
    {
        $classe = Commentaire::CIBLES[$type];
        $cible = $em->getRepository($classe)->find($id) ?? throw $this->createNotFoundException();
        $retour = $this->retour($type, $cible);

        if (!$this->isCsrfTokenValid('commentaire-'.$type.'-'.$id, $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Formulaire expiré, merci de réessayer.');

            return $retour;
        }

        $contenu = trim($request->request->getString('contenu'));
        $longueur = mb_strlen($contenu);
        if ($longueur < Commentaire::LONGUEUR_MIN || $longueur > Commentaire::LONGUEUR_MAX) {
            $this->addFlash('danger', \sprintf('Ton commentaire doit faire entre %d et %d caractères.', Commentaire::LONGUEUR_MIN, Commentaire::LONGUEUR_MAX));

            return $retour;
        }

        /** @var Profil $moi */
        $moi = $this->getUser();
        $moiId = $moi->getId();

        // Même précaution que pour les notes (SerieController::noter) : on repart d'un EntityManager vide,
        // pour que Doctrine n'essaie pas de réécrire l'épisode / la saison chargés plus haut.
        $em->clear();

        $commentaire = (new Commentaire())
            ->setAuteur($em->getReference(Profil::class, $moiId))
            ->setContenu($contenu);
        $setter = 'set'.ucfirst($type);
        $commentaire->$setter($em->getReference($classe, $id));

        $em->persist($commentaire);
        $em->flush();

        $this->addFlash('success', 'Commentaire publié.');

        return $retour;
    }

    /** L'auteur (ou un admin) peut supprimer un commentaire. */
    #[Route('/commentaire/{id}/supprimer', name: 'app_commentaire_supprimer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function supprimer(int $id, Request $request, CommentaireRepository $commentaireRepository, EntityManagerInterface $em): Response
    {
        $commentaire = $commentaireRepository->find($id) ?? throw $this->createNotFoundException();
        [$type, $cible] = match (true) {
            null !== $commentaire->getEpisode() => ['episode', $commentaire->getEpisode()],
            null !== $commentaire->getChapitre() => ['chapitre', $commentaire->getChapitre()],
            default => ['saison', $commentaire->getSaison()],
        };
        $retour = $this->retour($type, $cible);

        /** @var Profil $moi */
        $moi = $this->getUser();
        $estAuteur = $commentaire->getAuteur()?->getId() === $moi->getId();

        if (!$this->isCsrfTokenValid('commentaire-supprimer-'.$id, $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Formulaire expiré, merci de réessayer.');
        } elseif (!$estAuteur && !$this->isGranted('ROLE_ADMIN')) {
            $this->addFlash('danger', 'Tu ne peux supprimer que tes propres commentaires.');
        } else {
            $em->remove($commentaire);
            $em->flush();
            $this->addFlash('success', 'Commentaire supprimé.');
        }

        return $retour;
    }

    /** Page où s'affichent les commentaires de la cible. */
    private function retour(string $type, object $cible): RedirectResponse
    {
        if ($cible instanceof Saison) {
            return $this->redirectToRoute('app_serie_show', [
                'id' => $cible->getIdSerie()?->getId(),
                '_fragment' => 'saison-'.$cible->getId(),
            ]);
        }

        return $this->redirectToRoute('episode' === $type ? 'app_episode_show' : 'app_chapitre_show', [
            'id' => $cible->getId(),
            '_fragment' => 'commentaires',
        ]);
    }
}
