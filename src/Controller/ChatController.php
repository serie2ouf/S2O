<?php

namespace App\Controller;

use App\Entity\Message;
use App\Entity\Profil;
use App\Repository\AmitieRepository;
use App\Repository\MessageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Chat entre amis, avec la table `message` existante.
 * La page se rafraîchit toute seule (appel JSON toutes les 3 secondes) et l'envoi se fait sans recharger.
 * Sans JavaScript, le formulaire fonctionne quand même (envoi classique puis redirection).
 */
#[Route('/amis/chat')]
#[IsGranted('ROLE_USER')]
final class ChatController extends AbstractController
{
    public const LONGUEUR_MAX = 255; // taille de la colonne message.contenue_message

    #[Route('/{id}', name: 'app_chat_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Profil $ami, AmitieRepository $amitieRepository, MessageRepository $messageRepository): Response
    {
        $moiId = $this->moiId();
        $this->verifierAmitie($amitieRepository, $moiId, $ami);

        $messageRepository->marquerLus($moiId, $ami->getId());

        return $this->render('ami/chat.html.twig', [
            'ami' => $ami,
            'messages' => $messageRepository->conversation($moiId, $ami->getId()),
            'longueurMax' => self::LONGUEUR_MAX,
        ]);
    }

    #[Route('/{id}/envoyer', name: 'app_chat_envoyer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function envoyer(int $id, Request $request, AmitieRepository $amitieRepository, EntityManagerInterface $em): Response
    {
        $moiId = $this->moiId();
        $enJson = 'json' === $request->getPreferredFormat();
        $erreur = null;

        $contenu = trim(preg_replace('/\s+/u', ' ', $request->request->getString('contenu')) ?? '');

        if (!$this->isCsrfTokenValid('chat-'.$id, $request->request->getString('_token'))) {
            $erreur = 'Page expirée, recharge-la pour continuer.';
        } elseif (!$amitieRepository->sontAmis($moiId, $id)) {
            $erreur = 'Vous n\'êtes pas (ou plus) amis.';
        } elseif ('' === $contenu) {
            $erreur = 'Message vide.';
        } elseif (mb_strlen($contenu) > self::LONGUEUR_MAX) {
            $erreur = \sprintf('%d caractères maximum.', self::LONGUEUR_MAX);
        }

        if (null !== $erreur) {
            if ($enJson) {
                return $this->json(['erreur' => $erreur], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            $this->addFlash('danger', $erreur);

            return $this->redirectToRoute('app_chat_show', ['id' => $id]);
        }

        $message = (new Message())
            ->setIdProfil($em->getReference(Profil::class, $moiId))
            ->setIdProfilEnvoyer($em->getReference(Profil::class, $id))
            ->setContenuMessage($contenu)
            ->setDateMessage(new \DateTime());
        $em->persist($message);
        $em->flush();

        if ($enJson) {
            return $this->json(['messages' => [$this->versTableau($message, $moiId)]]);
        }

        return $this->redirectToRoute('app_chat_show', ['id' => $id, '_fragment' => 'bas']);
    }

    /** Messages arrivés après le dernier affiché (appelé en boucle par la page du chat). */
    #[Route('/{id}/nouveaux', name: 'app_chat_nouveaux', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function nouveaux(int $id, Request $request, AmitieRepository $amitieRepository, MessageRepository $messageRepository): JsonResponse
    {
        $moiId = $this->moiId();
        if (!$amitieRepository->sontAmis($moiId, $id)) {
            return $this->json(['erreur' => 'Vous n\'êtes pas (ou plus) amis.'], Response::HTTP_FORBIDDEN);
        }

        $messages = $messageRepository->conversation($moiId, $id, max(0, $request->query->getInt('apres')));
        if ([] !== $messages) {
            $messageRepository->marquerLus($moiId, $id);
        }

        return $this->json([
            'messages' => array_map(fn (Message $m) => $this->versTableau($m, $moiId), $messages),
        ]);
    }

    /** @return array{id: int, moi: bool, contenu: string, heure: string} */
    private function versTableau(Message $message, int $moiId): array
    {
        return [
            'id' => $message->getId(),
            'moi' => $message->getIdProfil()?->getId() === $moiId,
            'contenu' => (string) $message->getContenuMessage(),
            'heure' => $message->getDateMessage()?->format('d/m H:i') ?? '',
        ];
    }

    private function verifierAmitie(AmitieRepository $amitieRepository, int $moiId, Profil $ami): void
    {
        if (!$amitieRepository->sontAmis($moiId, $ami->getId())) {
            throw $this->createAccessDeniedException('Le chat est réservé à tes amis.');
        }
    }

    private function moiId(): int
    {
        /** @var Profil $moi */
        $moi = $this->getUser();

        return $moi->getId();
    }
}
