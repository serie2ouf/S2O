<?php

namespace App\Service;

use App\Entity\Livre;
use App\Repository\SerieRepository;

/**
 * Image d'un manga, chemin relatif à public/ (à passer à asset()) :
 *  1. l'image propre au manga si elle existe (livre.image_livre → images/manga/…) ;
 *  2. sinon l'affiche de la série du même nom (« Dragon Ball » → « Dragon Ball Z », → images/anime/…).
 */
final class MangaImageService
{
    /** @var array<string, string>|null [nom de série en minuscules => fichier] */
    private ?array $affichesSeries = null;

    public function __construct(private readonly SerieRepository $serieRepository)
    {
    }

    /**
     * @param iterable<Livre> $livres
     *
     * @return array<int, string> [livreId => chemin relatif à public/]
     */
    public function pour(iterable $livres): array
    {
        $images = [];
        foreach ($livres as $livre) {
            $image = $this->image($livre);
            if (null !== $image) {
                $images[$livre->getId()] = $image;
            }
        }

        return $images;
    }

    public function image(Livre $livre): ?string
    {
        if ($livre->getImageLivre()) {
            return 'images/manga/'.$livre->getImageLivre();
        }

        $affiches = $this->affichesSeries();
        $titre = mb_strtolower((string) $livre->getTitre());
        $fichier = $affiches[$titre] ?? null;
        if (null === $fichier) {
            foreach ($affiches as $nom => $f) {
                if (str_starts_with($nom, $titre)) {
                    $fichier = $f;
                    break;
                }
            }
        }

        return null === $fichier ? null : 'images/anime/'.$fichier;
    }

    /** @return array<string, string> */
    private function affichesSeries(): array
    {
        if (null === $this->affichesSeries) {
            $this->affichesSeries = [];
            foreach ($this->serieRepository->findAll() as $serie) {
                if ($serie->getImageSerie()) {
                    $this->affichesSeries[mb_strtolower($serie->getNomSerie())] = $serie->getImageSerie();
                }
            }
        }

        return $this->affichesSeries;
    }
}
