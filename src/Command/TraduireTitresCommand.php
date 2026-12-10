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
 * Traduit en français les titres d'épisodes importés en anglais (API DeepL).
 *
 * Prérequis : une clé DeepL gratuite (500 000 caractères / mois) dans .env.local :
 *   DEEPL_API_KEY=xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx:fx
 *
 * Utilisation :
 *   php bin/console app:traduire-titres                    (toutes les séries)
 *   php bin/console app:traduire-titres --serie="Naruto"   (une seule série)
 *
 * À lancer UNE fois après app:import-episodes : DeepL traduit depuis l'anglais,
 * donc relancer la commande sur des titres déjà en français les abîmerait.
 */
#[AsCommand(
    name: 'app:traduire-titres',
    description: 'Traduit en français les titres d\'épisodes (DeepL)',
)]
class TraduireTitresCommand extends Command
{
    private const LOT = 50;

    public function __construct(
        private readonly HttpClientInterface $http,
        private readonly Connection $db,
        #[Autowire(env: 'default::DEEPL_API_KEY')] private readonly ?string $cle = null,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('serie', null, InputOption::VALUE_REQUIRED, 'Traduire une seule série (nom exact en base)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if (!$this->cle) {
            $io->error('Ajoute ta clé DeepL dans .env.local : DEEPL_API_KEY=ta-cle:fx');

            return Command::FAILURE;
        }

        // Clé gratuite (se termine par « :fx ») → api-free, sinon API payante.
        $url = str_ends_with($this->cle, ':fx')
            ? 'https://api-free.deepl.com/v2/translate'
            : 'https://api.deepl.com/v2/translate';

        $sql = 'SELECT e.id, e.titre_episode FROM episode e
                INNER JOIN saison sa ON sa.id = e.id_saison_id
                INNER JOIN serie s ON s.id = sa.id_serie_id';
        $params = [];
        if (null !== $serie = $input->getOption('serie')) {
            $sql .= ' WHERE s.nom_serie = ?';
            $params[] = $serie;
        }
        $sql .= ' ORDER BY e.id';

        // Les titres génériques (« Episode 12 ») sont ignorés.
        $episodes = array_values(array_filter(
            $this->db->fetchAllAssociative($sql, $params),
            static fn (array $e): bool => !preg_match('/^(episode|épisode)\s*\d+$/iu', trim($e['titre_episode'])),
        ));

        if ([] === $episodes) {
            $io->warning('Aucun titre à traduire.');

            return Command::SUCCESS;
        }

        $io->title(\sprintf('Traduction de %d titres', \count($episodes)));
        $io->progressStart(\count($episodes));

        $faits = 0;
        foreach (array_chunk($episodes, self::LOT) as $lot) {
            $reponse = $this->http->request('POST', $url, [
                'headers' => ['Authorization' => 'DeepL-Auth-Key '.$this->cle],
                'json' => [
                    'text' => array_column($lot, 'titre_episode'),
                    'source_lang' => 'EN',
                    'target_lang' => 'FR',
                ],
                'timeout' => 60,
            ]);

            if (200 !== $code = $reponse->getStatusCode()) {
                $io->newLine(2);
                $io->error(match ($code) {
                    403 => 'Clé DeepL refusée : vérifie DEEPL_API_KEY.',
                    456 => 'Quota DeepL du mois épuisé.',
                    default => "Erreur DeepL (code $code).",
                }.\sprintf(' %d titres traduits avant l\'arrêt.', $faits));

                return Command::FAILURE;
            }

            $traductions = $reponse->toArray()['translations'] ?? [];
            $this->db->transactional(function (Connection $db) use ($lot, $traductions, &$faits): void {
                foreach ($lot as $i => $episode) {
                    $titre = $traductions[$i]['text'] ?? null;
                    if ($titre) {
                        $db->update('episode', ['titre_episode' => mb_substr($titre, 0, 255)], ['id' => $episode['id']]);
                        ++$faits;
                    }
                }
            });

            $io->progressAdvance(\count($lot));
        }

        $io->progressFinish();
        $io->success("$faits titres traduits en français.");

        return Command::SUCCESS;
    }
}
