<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\Profil;
use App\Repository\CommandeRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/mes-commandes')]
#[IsGranted('ROLE_USER')]
final class CommandeController extends AbstractController
{
    #[Route('', name: 'app_commande_index', methods: ['GET'])]
    public function index(CommandeRepository $commandeRepository): Response
    {
        /** @var Profil $profil */
        $profil = $this->getUser();

        return $this->render('commande/index.html.twig', [
            'commandes' => $commandeRepository->findDuProfil($profil),
        ]);
    }

    #[Route('/{id}', name: 'app_commande_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Commande $commande): Response
    {
        // Un utilisateur ne voit que ses propres commandes (404 plutôt que 403 pour ne rien révéler).
        if ($commande->getIdProfil()?->getId() !== $this->getUser()?->getId()) {
            throw $this->createNotFoundException();
        }

        return $this->render('commande/show.html.twig', [
            'commande' => $commande,
        ]);
    }
}
