<?php

namespace App\Tests\Entity;

use App\Entity\Amitie;
use App\Entity\Profil;
use PHPUnit\Framework\TestCase;

final class AmitieTest extends TestCase
{
    private function profil(int $id, string $nom): Profil
    {
        $profil = (new Profil())->setEmail($nom.'@s2o.fr')->setPassword('x')->setNomUtilisateur($nom);
        (new \ReflectionProperty($profil, 'id'))->setValue($profil, $id);

        return $profil;
    }

    public function testUneDemandeCommenceEnAttente(): void
    {
        $amitie = (new Amitie())->setDemandeur($this->profil(1, 'alice'))->setReceveur($this->profil(2, 'bob'));

        self::assertFalse($amitie->estAcceptee());
        self::assertNull($amitie->getDateReponse());
    }

    public function testAccepterDonneUneDateDeReponse(): void
    {
        $amitie = (new Amitie())->setDemandeur($this->profil(1, 'alice'))->setReceveur($this->profil(2, 'bob'))->accepter();

        self::assertTrue($amitie->estAcceptee());
        self::assertNotNull($amitie->getDateReponse());
    }

    public function testLAutreProfilDependDeQuiRegarde(): void
    {
        $alice = $this->profil(1, 'alice');
        $bob = $this->profil(2, 'bob');
        $amitie = (new Amitie())->setDemandeur($alice)->setReceveur($bob);

        self::assertSame($bob, $amitie->getAutre($alice));
        self::assertSame($alice, $amitie->getAutre(2));
        self::assertTrue($amitie->concerne(1));
        self::assertTrue($amitie->concerne(2));
        self::assertFalse($amitie->concerne(3));
    }
}
