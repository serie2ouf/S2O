<?php

namespace App\Command;

use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Importe les vraies saisons et les vrais épisodes (titre + date de sortie)
 * depuis l'API publique Jikan (données MyAnimeList).
 *
 * Utilisation :
 *   php bin/console app:import-episodes                     (toutes les séries)
 *   php bin/console app:import-episodes --serie="Naruto"    (une seule série)
 *
 * ATTENTION : pour chaque série importée, les saisons et épisodes existants
 * sont remplacés (les notes de ces épisodes sont supprimées avec eux).
 */
#[AsCommand(
    name: 'app:import-episodes',
    description: 'Importe les vrais titres et dates de sortie des épisodes depuis Jikan (MyAnimeList)',
)]
class ImportEpisodesCommand extends Command
{
    private const API = 'https://api.jikan.moe/v4';

    /**
     * nom_serie en base => [id MyAnimeList de la saison 1, mot-clé de contrôle, nb max de saisons]
     * Le mot-clé sert à vérifier que l'id correspond bien à la série ; sinon on cherche par nom.
     */
    private const SERIES = [
        'One Piece'                                => [21,    'one piece',                1],
        "L'Attaque des Titans"                     => [16498, 'shingeki no kyojin',       4],
        'Black Clover'                             => [34572, 'black clover',             1],
        'Re:Zero - Starting Life in Another World' => [31240, 're:zero',                  3],
        'Mushoku Tensei: Jobless Reincarnation'    => [39535, 'mushoku tensei',           3],
        'Naruto'                                   => [20,    'naruto',                   1],
        'Oshi no Ko'                               => [52034, 'oshi no ko',               3],
        'Demon Slayer'                             => [38000, 'kimetsu no yaiba',         4],
        'Jujutsu Kaisen'                           => [40748, 'jujutsu kaisen',           3],
        'My Hero Academia'                         => [31964, 'boku no hero academia',    4],
        'Fullmetal Alchemist: Brotherhood'         => [5114,  'fullmetal alchemist',      1],
        'Death Note'                               => [1535,  'death note',               1],
        'Hunter x Hunter'                          => [11061, 'hunter x hunter',          1],
        'Dragon Ball Z'                            => [813,   'dragon ball z',            1],
        'Bleach'                                   => [269,   'bleach',                   2],
        'Spy x Family'                             => [50265, 'spy x family',             3],
        'Chainsaw Man'                             => [44511, 'chainsaw man',             1],
        'Tokyo Ghoul'                              => [22319, 'tokyo ghoul',              4],
        'One Punch Man'                            => [30276, 'one punch man',            3],
        'Mob Psycho 100'                           => [32182, 'mob psycho 100',           3],
        'Haikyu!!'                                 => [20583, 'haikyuu',                  4],
        'Vinland Saga'                             => [37521, 'vinland saga',             2],
        'Steins;Gate'                              => [9253,  'steins;gate',              1],
        'Code Geass'                               => [1575,  'code geass',               2],
        'Cowboy Bebop'                             => [1,     'cowboy bebop',             1],
        'Neon Genesis Evangelion'                  => [30,    'evangelion',               1],
        'Sword Art Online'                         => [11757, 'sword art online',         4],
        'Fairy Tail'                               => [6702,  'fairy tail',               3],
        'Dr. Stone'                                => [38691, 'dr. stone',                4],
        'The Promised Neverland'                   => [37779, 'yakusoku no neverland',    2],
        'Fire Force'                               => [38671, 'enen no shouboutai',       3],
        'Blue Lock'                                => [49596, 'blue lock',                2],
        'Frieren'                                  => [52991, 'frieren',                  2],
        'Solo Leveling'                            => [52299, 'solo leveling',            2],
        'Dandadan'                                 => [57334, 'dandadan',                 2],
        'Kaguya-sama: Love is War'                 => [37999, 'kaguya',                   3],
        'Your Lie in April'                        => [23273, 'shigatsu wa kimi no uso',  1],
        'Assassination Classroom'                  => [24833, 'ansatsu kyoushitsu',       2],
        'Tokyo Revengers'                          => [42249, 'tokyo revengers',          3],
        "Hell's Paradise"                          => [46569, 'jigokuraku',               2],
        'Mashle'                                   => [52211, 'mashle',                   2],
        'Bocchi the Rock!'                         => [47917, 'bocchi the rock',          1],
        'Made in Abyss'                            => [34599, 'made in abyss',            2],
        'Overlord'                                 => [29803, 'overlord',                 4],
        'Moi, quand je me réincarne en Slime'      => [37430, 'slime',                    3],
        'KonoSuba'                                 => [30831, 'konosuba',                 3],
        'Gintama'                                  => [918,   'gintama',                  4],
        "JoJo's Bizarre Adventure"                 => [14719, 'jojo',                     4],
        'Erased'                                   => [31043, 'boku dake ga inai machi',  1],
        'Psycho-Pass'                              => [13601, 'psycho-pass',              3],
    ];

    private float $dernierAppel = 0;

    public function __construct(
        private readonly HttpClientInterface $http,
        private readonly Connection $db,
        #[Autowire('%kernel.project_dir%')] private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('serie', null, InputOption::VALUE_REQUIRED, 'Importer une seule série (nom exact en base)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $seule = $input->getOption('serie');

        $liste = self::SERIES;
        if ($seule !== null) {
            if (!isset($liste[$seule])) {
                $io->error("Série inconnue dans la liste : $seule");
                return Command::FAILURE;
            }
            $liste = [$seule => $liste[$seule]];
        }

        $io->title('Import des épisodes depuis MyAnimeList (Jikan)');
        $io->note('Compter environ 10 minutes pour les 50 séries (l\'API limite le nombre de requêtes).');

        $totalEp = 0;
        foreach ($liste as $nom => [$malId, $motCle, $maxSaisons]) {
            $io->section($nom);

            $serieId = $this->db->fetchOne('SELECT id FROM serie WHERE nom_serie = ?', [$nom]);
            if ($serieId === false) {
                $io->warning('Série absente de la base, ignorée.');
                continue;
            }

            try {
                // 1) trouver la saison 1 sur MyAnimeList
                $anime = $this->appel("/anime/$malId/full")['data'] ?? null;
                if (!$anime || !$this->correspond($anime, $motCle)) {
                    $io->text("  id $malId incorrect, recherche par nom « $motCle »…");
                    $res = $this->appel('/anime', ['q' => $motCle, 'type' => 'tv', 'order_by' => 'members', 'sort' => 'desc', 'limit' => 1]);
                    $id = $res['data'][0]['mal_id'] ?? null;
                    $anime = $id ? ($this->appel("/anime/$id/full")['data'] ?? null) : null;
                }
                if (!$anime) {
                    $io->warning('Introuvable sur MyAnimeList, ignorée.');
                    continue;
                }

                // 2) suivre les suites (« Sequel ») pour trouver les saisons TV suivantes
                $saisons = [];
                $courant = $anime;
                $vus = [];
                for ($sauts = 0; $courant && count($saisons) < $maxSaisons && $sauts < 12; $sauts++) {
                    $vus[$courant['mal_id']] = true;
                    if (($courant['type'] ?? '') === 'TV') {
                        $saisons[] = $courant;
                    }
                    $suiteId = $this->suite($courant);
                    $courant = ($suiteId && !isset($vus[$suiteId])) ? ($this->appel("/anime/$suiteId/full")['data'] ?? null) : null;
                }

                // 3) récupérer les épisodes de chaque saison
                $donnees = [];
                foreach ($saisons as $s) {
                    $eps = $this->episodes($s['mal_id']);
                    if ($eps === []) {
                        $io->text('  « ' . $s['title'] . ' » : aucun épisode listé sur MyAnimeList, saison ignorée.');
                        continue;
                    }
                    $donnees[] = ['anime' => $s, 'episodes' => $eps];
                }
                if ($donnees === []) {
                    $io->warning('Aucun épisode trouvé, données existantes conservées.');
                    continue;
                }

                // 4) remplacer les saisons/épisodes de la série dans la base
                $nbEp = $this->enregistrer((int) $serieId, $donnees);
                $totalEp += $nbEp;

                // 5) image de la série si elle manque
                $this->image((int) $serieId, $anime, $io);

                $io->text(sprintf('  <info>%d saison(s), %d épisode(s) importés</info>', count($donnees), $nbEp));
                foreach ($donnees as $i => $d) {
                    $io->text(sprintf('    Saison %d : %s (%d ép.)', $i + 1, $d['anime']['title'], count($d['episodes'])));
                }
            } catch (\Throwable $e) {
                $io->error('Erreur : ' . $e->getMessage() . ' — série ignorée, on continue.');
            }
        }

        $io->success("Import terminé : $totalEp épisodes.");

        return Command::SUCCESS;
    }

    /** Appel à l'API en respectant la limite (≈ 1 requête/seconde) et en réessayant si besoin. */
    private function appel(string $chemin, array $query = []): array
    {
        for ($essai = 1; $essai <= 5; $essai++) {
            $attente = 1.1 - (microtime(true) - $this->dernierAppel);
            if ($attente > 0) {
                usleep((int) ($attente * 1_000_000));
            }
            $this->dernierAppel = microtime(true);

            $rep = $this->http->request('GET', self::API . $chemin, ['query' => $query, 'timeout' => 30]);
            $code = $rep->getStatusCode();

            if ($code === 200) {
                return $rep->toArray(false);
            }
            if ($code === 404) {
                return [];
            }
            sleep(2 * $essai); // 429 (trop de requêtes) ou erreur serveur : on patiente
        }

        throw new \RuntimeException("L'API ne répond pas pour $chemin");
    }

    private function correspond(array $anime, string $motCle): bool
    {
        $norm = fn (?string $t) => preg_replace('/[^a-z0-9]/', '', strtolower($t ?? ''));
        $cle = $norm($motCle);
        $titres = [$anime['title'] ?? null, $anime['title_english'] ?? null];
        foreach ($anime['titles'] ?? [] as $t) {
            $titres[] = $t['title'] ?? null;
        }
        foreach ($titres as $t) {
            if ($cle !== '' && str_contains($norm($t), $cle)) {
                return true;
            }
        }

        return false;
    }

    private function suite(array $anime): ?int
    {
        foreach ($anime['relations'] ?? [] as $rel) {
            if (($rel['relation'] ?? '') === 'Sequel') {
                foreach ($rel['entry'] ?? [] as $e) {
                    if (($e['type'] ?? '') === 'anime') {
                        return (int) $e['mal_id'];
                    }
                }
            }
        }

        return null;
    }

    /** @return list<array{num:int, titre:string, date:?string}> */
    private function episodes(int $malId): array
    {
        $liste = [];
        $page = 1;
        do {
            $rep = $this->appel("/anime/$malId/episodes", ['page' => $page]);
            foreach ($rep['data'] ?? [] as $e) {
                $num = (int) $e['mal_id'];
                $titre = ($e['title'] ?? null) ?: (($e['title_romanji'] ?? null) ?: 'Épisode ' . $num);
                $liste[] = [
                    'num' => $num,
                    'titre' => mb_substr($titre, 0, 255),
                    'date' => !empty($e['aired']) ? substr($e['aired'], 0, 10) : null,
                ];
            }
            $suivante = $rep['pagination']['has_next_page'] ?? false;
            $page++;
        } while ($suivante && $page <= 30);

        return $liste;
    }

    private function enregistrer(int $serieId, array $donnees): int
    {
        $nb = 0;
        $this->db->transactional(function (Connection $db) use ($serieId, $donnees, &$nb) {
            // les notes des épisodes sont supprimées en cascade (ON DELETE CASCADE)
            $db->executeStatement(
                'DELETE e FROM episode e INNER JOIN saison s ON s.id = e.id_saison_id WHERE s.id_serie_id = ?',
                [$serieId]
            );
            $db->executeStatement('DELETE FROM saison WHERE id_serie_id = ?', [$serieId]);

            foreach ($donnees as $i => $d) {
                $debut = $d['anime']['aired']['from'] ?? null;
                $dateSaison = $debut ? substr($debut, 0, 10) : ($d['episodes'][0]['date'] ?? '1900-01-01');

                $db->insert('saison', [
                    'date_saison' => $dateSaison,
                    'num_saison' => $i + 1,
                    'id_serie_id' => $serieId,
                ]);
                $saisonId = (int) $db->lastInsertId();

                foreach ($d['episodes'] as $ep) {
                    $db->insert('episode', [
                        'num_episode' => $ep['num'],
                        'titre_episode' => $ep['titre'],
                        'date_sortie' => $ep['date'],
                        'id_saison_id' => $saisonId,
                    ]);
                    $nb++;
                }
            }
        });

        return $nb;
    }

    /** Télécharge l'affiche de la série dans public/images/anime/ si elle n'existe pas. */
    private function image(int $serieId, array $anime, SymfonyStyle $io): void
    {
        $fichier = $this->db->fetchOne('SELECT image_serie FROM serie WHERE id = ?', [$serieId]);
        $dossier = $this->projectDir . '/public/images/anime';

        if ($fichier && is_file("$dossier/$fichier")) {
            return;
        }

        $url = $anime['images']['jpg']['large_image_url'] ?? $anime['images']['jpg']['image_url'] ?? null;
        if (!$url) {
            return;
        }

        if (!$fichier) {
            $fichier = 'mal-' . $anime['mal_id'] . '.jpg';
        }

        try {
            $contenu = $this->http->request('GET', $url, ['timeout' => 30])->getContent();
            if (!is_dir($dossier)) {
                mkdir($dossier, 0775, true);
            }
            file_put_contents("$dossier/$fichier", $contenu);
            $this->db->update('serie', ['image_serie' => $fichier], ['id' => $serieId]);
            $io->text("  image enregistrée : images/anime/$fichier");
        } catch (\Throwable) {
            $io->text('  (image non téléchargée)');
        }
    }
}
