<?php

namespace App\Service;

use App\Entity\Favori;
use App\Entity\Profil;
use App\Repository\FavoriRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Favoris : épisodes, personnages et musiques, 3 maximum par type.
 * (La base refuse aussi un 4e favori grâce au trigger TR_favori_max_3.)
 */
final class FavoriService
{
    /** @var array<int, array<string, list<int>>> cache par profil pour la requête en cours */
    private array $cache = [];

    public function __construct(
        private readonly FavoriRepository $favoris,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /** @return list<int> */
    public function ids(int $profilId, string $type): array
    {
        $this->cache[$profilId] ??= $this->favoris->idsParType($profilId);

        return $this->cache[$profilId][$type] ?? [];
    }

    /**
     * Ajoute la cible aux favoris, ou l'en retire si elle y est déjà.
     *
     * @return string message à afficher
     *
     * @throws \DomainException type inconnu, cible introuvable ou déjà 3 favoris de ce type
     */
    public function basculer(int $profilId, string $type, int $cibleId): string
    {
        $classe = Favori::TYPES[$type] ?? throw new \DomainException('Type de favori inconnu.');
        $libelle = Favori::LIBELLES[$type];

        $existant = $this->favoris->findOneBy(['profil' => $profilId, $type => $cibleId]);
        if (null !== $existant) {
            $this->em->remove($existant);
            $this->em->flush();
            unset($this->cache[$profilId]);

            return 'Retiré de tes favoris.';
        }

        if (0 === $this->em->getRepository($classe)->count(['id' => $cibleId])) {
            throw new \DomainException('Élément introuvable.');
        }

        if (\count($this->ids($profilId, $type)) >= Favori::MAX_PAR_TYPE) {
            throw new \DomainException(\sprintf(
                'Tu as déjà %d favoris dans les %s : retires-en un (depuis ton profil) avant d\'en ajouter un autre.',
                Favori::MAX_PAR_TYPE,
                $libelle,
            ));
        }

        $favori = (new Favori())->setProfil($this->em->getReference(Profil::class, $profilId));
        $setter = 'set'.ucfirst($type);
        $favori->$setter($this->em->getReference($classe, $cibleId));

        $this->em->persist($favori);
        $this->em->flush();
        unset($this->cache[$profilId]);

        return \sprintf('Ajouté à tes favoris (%s : %d/%d).', $libelle, \count($this->ids($profilId, $type)), Favori::MAX_PAR_TYPE);
    }
}
