<?php

namespace App\Tests\Panier;

use App\Entity\Produit;
use App\Panier\PanierException;
use App\Panier\PanierService;
use App\Repository\ProduitRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

final class PanierServiceTest extends TestCase
{
    /** @var array<int, Produit> */
    private array $produits;
    private PanierService $panier;

    protected function setUp(): void
    {
        $this->produits = [
            1 => $this->produit(1, 'T-shirt', 20, 3, ['S', 'M']),
            2 => $this->produit(2, 'Figurine', 49.5, 5),
            3 => $this->produit(3, 'Poster', 9, 0),
        ];

        $repo = $this->createStub(ProduitRepository::class);
        $repo->method('find')->willReturnCallback(fn ($id) => $this->produits[$id] ?? null);
        $repo->method('findBy')->willReturnCallback(fn (array $c) => array_values(array_intersect_key($this->produits, array_flip($c['id']))));

        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));
        $stack = new RequestStack();
        $stack->push($request);

        $this->panier = new PanierService($stack, $repo);
    }

    public function testUneTailleEstObligatoirePourUnVetement(): void
    {
        $this->expectException(PanierException::class);
        $this->panier->ajouter($this->produits[1]);
    }

    public function testUneTailleInconnueEstRefusee(): void
    {
        $this->expectException(PanierException::class);
        $this->panier->ajouter($this->produits[1], 1, 'XXL');
    }

    public function testUnProduitEnRuptureNePeutPasEtreAjoute(): void
    {
        $this->expectException(PanierException::class);
        $this->panier->ajouter($this->produits[3]);
    }

    public function testLeStockEstVerifieToutesTaillesConfondues(): void
    {
        $this->panier->ajouter($this->produits[1], 2, 'M');
        $this->panier->ajouter($this->produits[1], 1, 'S');

        $this->expectException(PanierException::class);
        $this->panier->ajouter($this->produits[1], 1, 'S');
    }

    public function testAjoutModificationEtTotal(): void
    {
        $this->panier->ajouter($this->produits[1], 2, 'M');
        $this->panier->ajouter($this->produits[2], 1);
        $this->panier->ajouter($this->produits[2], 2); // même ligne : les quantités s'additionnent

        self::assertCount(2, $this->panier->getLignes());
        self::assertSame(5, $this->panier->getNombreArticles());
        self::assertEqualsWithDelta(2 * 20 + 3 * 49.5, $this->panier->getTotal(), 0.001);

        $this->panier->modifier('2', 5);
        self::assertSame(7, $this->panier->getNombreArticles());

        $this->panier->modifier('1-M', 0);
        self::assertCount(1, $this->panier->getLignes());

        $this->panier->vider();
        self::assertTrue($this->panier->estVide());
    }

    public function testModifierAuDelaDuStockEstRefuse(): void
    {
        $this->panier->ajouter($this->produits[2], 1);

        $this->expectException(PanierException::class);
        $this->panier->modifier('2', 6);
    }

    public function testUnProduitSupprimeDisparaitDuPanier(): void
    {
        $this->panier->ajouter($this->produits[2], 1);
        unset($this->produits[2]);

        self::assertSame([], $this->panier->getLignes());
        self::assertTrue($this->panier->estVide());
    }

    /**
     * @param list<string>|null $tailles
     */
    private function produit(int $id, string $nom, float $prix, int $stock, ?array $tailles = null): Produit
    {
        $produit = (new Produit())->setNomProduit($nom)->setPrixProduit($prix)->setDescProduit('-')->setStock($stock)->setTailles($tailles);
        (new \ReflectionProperty($produit, 'id'))->setValue($produit, $id);

        return $produit;
    }
}
