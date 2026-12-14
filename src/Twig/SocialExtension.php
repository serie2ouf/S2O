<?php

namespace App\Twig;

use App\Entity\Profil;
use App\Repository\AmitieRepository;
use App\Repository\MessageRepository;
use App\Service\FavoriService;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Fonctions Twig de la partie sociale :
 *  - amis_notifications() : messages non lus + demandes d'ami reçues (pastille du menu) ;
 *  - favoris_ids('episode'|'personnage'|'musique') : ids mis en favori par l'utilisateur connecté.
 */
final class SocialExtension extends AbstractExtension
{
    private ?int $notifications = null;

    public function __construct(
        private readonly Security $security,
        private readonly MessageRepository $messages,
        private readonly AmitieRepository $amities,
        private readonly FavoriService $favoris,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('amis_notifications', $this->notifications(...)),
            new TwigFunction('favoris_ids', $this->favorisIds(...)),
        ];
    }

    public function notifications(): int
    {
        $moi = $this->security->getUser();
        if (!$moi instanceof Profil) {
            return 0;
        }

        return $this->notifications ??= $this->messages->nbNonLus($moi->getId()) + $this->amities->nbDemandesRecues($moi->getId());
    }

    /** @return list<int> */
    public function favorisIds(string $type): array
    {
        $moi = $this->security->getUser();

        return $moi instanceof Profil ? $this->favoris->ids($moi->getId(), $type) : [];
    }
}
