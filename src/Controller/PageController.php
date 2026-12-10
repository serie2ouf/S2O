<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Pages d'information liées dans le pied de page (avant : erreurs 404). */
final class PageController extends AbstractController
{
    #[Route('/a-propos', name: 'app_page_a_propos', methods: ['GET'])]
    public function aPropos(): Response
    {
        return $this->render('page/a_propos.html.twig');
    }

    #[Route('/faq', name: 'app_page_faq', methods: ['GET'])]
    public function faq(): Response
    {
        return $this->render('page/faq.html.twig');
    }

    #[Route('/regles', name: 'app_page_regles', methods: ['GET'])]
    public function regles(): Response
    {
        return $this->render('page/regles.html.twig');
    }

    #[Route('/mentions-legales', name: 'app_page_mentions_legales', methods: ['GET'])]
    public function mentionsLegales(): Response
    {
        return $this->render('page/mentions_legales.html.twig');
    }

    #[Route('/confidentialite', name: 'app_page_confidentialite', methods: ['GET'])]
    public function confidentialite(): Response
    {
        return $this->render('page/confidentialite.html.twig');
    }

    #[Route('/cgu', name: 'app_page_cgu', methods: ['GET'])]
    public function cgu(): Response
    {
        return $this->render('page/cgu.html.twig');
    }
}
