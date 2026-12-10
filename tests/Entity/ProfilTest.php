<?php

namespace App\Tests\Entity;

use App\Entity\Profil;
use PHPUnit\Framework\TestCase;

final class ProfilTest extends TestCase
{
    private function profil(): Profil
    {
        $profil = (new Profil())->setEmail('a@b.fr')->setPassword('$2y$13$abcdefghijklmnopqrstuv')->setNomUtilisateur('A');
        (new \ReflectionProperty($profil, 'id'))->setValue($profil, 1);

        return $profil;
    }

    public function testUnUtilisateurInchangeResteConnecte(): void
    {
        $profil = $this->profil();
        $enSession = unserialize(serialize($profil)); // le mot de passe n'y est plus qu'une empreinte

        self::assertTrue($enSession->isEqualTo(clone $profil));
    }

    public function testUnUtilisateurBanniEntreTempsEstDeconnecte(): void
    {
        $profil = $this->profil();
        $enSession = unserialize(serialize($profil));
        $banni = (clone $profil)->setStatut(Profil::STATUT_BANNI);

        self::assertTrue($banni->estBanni());
        self::assertFalse($enSession->isEqualTo($banni));
    }

    public function testUnChangementDeMotDePasseDeconnecteLesAutresSessions(): void
    {
        $profil = $this->profil();
        $enSession = unserialize(serialize($profil));

        self::assertFalse($enSession->isEqualTo((clone $profil)->setPassword('$2y$13$autrehashautrehashautre')));
    }
}
