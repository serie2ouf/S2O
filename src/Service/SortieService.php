<?php

namespace App\Service;

use App\Entity\Chapitre;
use App\Entity\Episode;
use App\Repository\ChapitreRepository;
use App\Repository\EpisodeRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Fil des « Dernières sorties » : épisodes ET chapitres mélangés, du plus récent au plus ancien, paginé.
 * Avec un filtre de genre, seuls les épisodes sont affichés (les mangas n'ont pas de genre).
 */
final class SortieService
{
    public function __construct(
        private readonly EpisodeRepository $episodeRepository,
        private readonly ChapitreRepository $chapitreRepository,
        private readonly NoteService $noteService,
        private readonly MangaImageService $mangaImages,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /**
     * @return array{
     *     sorties: list<array{type: 'episode'|'chapitre', item: Episode|Chapitre}>,
     *     stats: array<int, array{moyenne: float, votes: int}>,
     *     images: array<int, string>,
     *     total: int,
     *     page: int,
     *     nbPages: int
     * }
     */
    public function page(int $page = 1, int $parPage = 24, ?int $genreId = null): array
    {
        $total = null !== $genreId
            ? $this->episodeRepository->countSorties($genreId)
            : $this->episodeRepository->countSorties() + $this->chapitreRepository->count([]);
        $nbPages = max(1, (int) ceil($total / $parPage));
        $page = min(max(1, $page), $nbPages);
        $debut = ($page - 1) * $parPage;

        if (null !== $genreId) {
            $sorties = array_map(
                static fn (Episode $e): array => ['type' => 'episode', 'item' => $e],
                $this->episodeRepository->findDernieresSorties($parPage, $debut, $genreId),
            );
        } else {
            $sorties = $this->pageMelangee($debut, $parPage);
        }

        $episodes = [];
        $livres = [];
        foreach ($sorties as $sortie) {
            if ('episode' === $sortie['type']) {
                $episodes[] = $sortie['item'];
            } elseif (null !== $sortie['item']->getIdLivre()) {
                $livres[$sortie['item']->getIdLivre()->getId()] = $sortie['item']->getIdLivre();
            }
        }

        return [
            'sorties' => $sorties,
            'stats' => $this->noteService->statsEpisodes($episodes),
            'images' => $this->mangaImages->pour($livres),
            'total' => $total,
            'page' => $page,
            'nbPages' => $nbPages,
        ];
    }

    /**
     * Une page du fil mélangé. Le tri et la pagination sont faits par SQL Server (UNION ALL + OFFSET/FETCH),
     * puis on charge seulement les épisodes et chapitres de la page.
     *
     * @return list<array{type: 'episode'|'chapitre', item: Episode|Chapitre}>
     */
    private function pageMelangee(int $debut, int $limite): array
    {
        $conn = $this->em->getConnection();
        $sql = $conn->getDatabasePlatform()->modifyLimitQuery(
            "SELECT t.type_sortie, t.id FROM (
                SELECT 'episode' AS type_sortie, e.id AS id, e.date_sortie AS date_sortie
                FROM episode e
                INNER JOIN saison sa ON sa.id = e.id_saison_id
                INNER JOIN serie s ON s.id = sa.id_serie_id
                UNION ALL
                SELECT 'chapitre' AS type_sortie, c.id AS id, c.date_sortie AS date_sortie
                FROM chapitre c
            ) t
            ORDER BY CASE WHEN t.date_sortie IS NULL THEN 1 ELSE 0 END, t.date_sortie DESC, t.type_sortie ASC, t.id DESC",
            $limite,
            $debut,
        );
        $lignes = $conn->fetchAllAssociative($sql);

        $ids = ['episode' => [], 'chapitre' => []];
        foreach ($lignes as $ligne) {
            $ids[$ligne['type_sortie']][] = (int) $ligne['id'];
        }
        $episodes = $this->episodeRepository->findAvecSerie($ids['episode']);
        $chapitres = $this->chapitreRepository->findAvecLivre($ids['chapitre']);

        $sorties = [];
        foreach ($lignes as $ligne) {
            $item = 'episode' === $ligne['type_sortie'] ? ($episodes[(int) $ligne['id']] ?? null) : ($chapitres[(int) $ligne['id']] ?? null);
            if (null !== $item) {
                $sorties[] = ['type' => $ligne['type_sortie'], 'item' => $item];
            }
        }

        return $sorties;
    }
}
