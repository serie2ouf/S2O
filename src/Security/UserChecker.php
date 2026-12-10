<?php

namespace App\Security;

use App\Entity\Profil;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Refuse la connexion des comptes bannis (profil.statut = 'banni').
 * Vérifié à la connexion (formulaire et « se souvenir de moi »).
 * Un utilisateur déjà connecté qui se fait bannir est déconnecté à sa requête suivante : voir Profil::isEqualTo().
 */
final class UserChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
        if ($user instanceof Profil && $user->estBanni()) {
            throw new CustomUserMessageAccountStatusException('Ton compte a été banni. Contacte l’équipe de Serie2Ouf si tu penses que c’est une erreur.');
        }
    }

    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
    }
}
