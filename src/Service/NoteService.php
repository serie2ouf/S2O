<?php

namespace App\Service;

use App\Entity\Chapitre;
use App\Entity\Episode;
use App\Entity\Serie;
use App\Repository\NoterChapitresRepository;
use App\Repository\NoterEpisodesRepository;
use App\Repository\SerieRepository;

/**
 * Calcule les moyennes affichées sur le site (notes sur 10).
 *
 * Règle : la note d'une saison ou d'une série est la moyenne des notes
 * moyennes de ses épisodes. Chaque épisode pèse donc autant, quel que soit
 * son nombre de votes.
 */
final class NoteService
{
    public const NOTE_MIN = 0;
    public const NOTE_MAX = 10;

    public function __construct(
        private readonly NoterEpisodesRepository $noterEpisodesRepository,
        private readonly SerieRepository $serieRepository,
        private readonly NoterChapitresRepository $noterChapitresRepository,
    ) {
    }

    /** Valide une note reçue d'un formulaire : un entier entre NOTE_MIN et NOTE_MAX, sinon null. */
    public static function validerNote(mixed $valeur): ?int
    {
        $note = filter_var($valeur, \FILTER_VALIDATE_INT, [
            'options' => ['min_range' => self::NOTE_MIN, 'max_range' => self::NOTE_MAX],
        ]);

        return false === $note ? null : $note;
    }

    /**
     * Stats de chaque épisode d'une liste : [episodeId => ['moyenne' => float, 'votes' => int]].
     *
     * @param Episode[] $episodes
     *
     * @return array<int, array{moyenne: float, votes: int}>
     */
    public function statsEpisodes(array $episodes): array
    {
        $ids = array_map(static fn (Episode $e): int => $e->getId(), $episodes);
        $stats = [];
        foreach ($this->noterEpisodesRepository->statsParEpisode($ids) as $ligne) {
            $stats[$ligne['episodeId']] = ['moyenne' => $ligne['moyenne'], 'votes' => $ligne['votes']];
        }

        return $stats;
    }

    /**
     * Toutes les stats d'une série : par épisode, par saison et globale.
     *
     * @return array{
     *     episodes: array<int, array{moyenne: float, votes: int}>,
     *     saisons: array<int, array{moyenne: float, votes: int, episodesNotes: int}>,
     *     serie: array{moyenne: float, votes: int, episodesNotes: int}|null
     * }
     */
    public function statsSerie(Serie $serie): array
    {
        $lignes = $this->noterEpisodesRepository->statsParEpisode(serieId: $serie->getId());

        $episodes = [];
        $parSaison = [];
        foreach ($lignes as $ligne) {
            $episodes[$ligne['episodeId']] = ['moyenne' => $ligne['moyenne'], 'votes' => $ligne['votes']];
            $parSaison[$ligne['saisonId']][] = $ligne;
        }

        return [
            'episodes' => $episodes,
            'saisons' => array_map($this->agreger(...), $parSaison),
            'serie' => [] === $lignes ? null : $this->agreger($lignes),
        ];
    }

    /**
     * Les séries les mieux notées (moyenne de tous leurs épisodes).
     *
     * @return list<array{serie: Serie, moyenne: float, votes: int, episodesNotes: int}>
     */
    public function classement(?int $genreId = null, int $limite = 20): array
    {
        $parSerie = [];
        foreach ($this->noterEpisodesRepository->statsParEpisode(genreId: $genreId) as $ligne) {
            $parSerie[$ligne['serieId']][] = $ligne;
        }

        if ([] === $parSerie) {
            return [];
        }

        $series = [];
        foreach ($this->serieRepository->findBy(['id' => array_keys($parSerie)]) as $serie) {
            $series[$serie->getId()] = $serie;
        }

        $classement = [];
        foreach ($parSerie as $serieId => $lignesSerie) {
            if (!isset($series[$serieId])) {
                continue;
            }
            $classement[] = ['serie' => $series[$serieId]] + $this->agreger($lignesSerie);
        }

        // Meilleure moyenne d'abord ; à égalité, la série la plus votée passe devant.
        usort($classement, static fn (array $a, array $b): int => [$b['moyenne'], $b['votes']] <=> [$a['moyenne'], $a['votes']]);

        return \array_slice($classement, 0, $limite);
    }

    /**
     * Note globale de chaque série notée : [serieId => {moyenne, votes, episodesNotes}].
     *
     * @return array<int, array{moyenne: float, votes: int, episodesNotes: int}>
     */
    public function statsToutesSeries(): array
    {
        return $this->grouperEtAgreger($this->noterEpisodesRepository->statsParEpisode(), 'serieId');
    }

    /**
     * Note globale de chaque manga noté : moyenne des notes de ses chapitres.
     *
     * @return array<int, array{moyenne: float, votes: int, episodesNotes: int}>
     */
    public function statsTousLivres(): array
    {
        return $this->grouperEtAgreger($this->noterChapitresRepository->statsParChapitre(), 'livreId');
    }

    /** @return array{moyenne: float, votes: int, episodesNotes: int}|null */
    public function statsLivre(int $livreId): ?array
    {
        return $this->grouperEtAgreger($this->noterChapitresRepository->statsParChapitre($livreId), 'livreId')[$livreId] ?? null;
    }

    /**
     * Stats de chaque chapitre d'une liste : [chapitreId => {moyenne, votes}].
     *
     * @param Chapitre[] $chapitres
     *
     * @return array<int, array{moyenne: float, votes: int}>
     */
    public function statsChapitres(array $chapitres): array
    {
        $ids = array_map(static fn (Chapitre $c): int => $c->getId(), $chapitres);
        $stats = [];
        foreach ($this->noterChapitresRepository->statsParChapitre(chapitreIds: $ids) as $l) {
            $stats[$l['chapitreId']] = ['moyenne' => $l['moyenne'], 'votes' => $l['votes']];
        }

        return $stats;
    }

    /**
     * @param list<array<string, mixed>> $lignes
     *
     * @return array<int, array{moyenne: float, votes: int, episodesNotes: int}>
     */
    private function grouperEtAgreger(array $lignes, string $cle): array
    {
        $groupes = [];
        foreach ($lignes as $ligne) {
            $groupes[$ligne[$cle]][] = $ligne;
        }

        return array_map($this->agreger(...), $groupes);
    }

    /**
     * @param non-empty-list<array{moyenne: float, votes: int}> $lignes
     *
     * @return array{moyenne: float, votes: int, episodesNotes: int}
     */
    private function agreger(array $lignes): array
    {
        return [
            'moyenne' => array_sum(array_column($lignes, 'moyenne')) / \count($lignes),
            'votes' => array_sum(array_column($lignes, 'votes')),
            'episodesNotes' => \count($lignes),
        ];
    }
}
