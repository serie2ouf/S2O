<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Ajoute la date de sortie des épisodes (tri de la page « Sorties récentes »).
 * Colonne nullable : les épisodes déjà en base restent valides,
 * il suffit ensuite de renseigner leur date.
 */
final class Version20261209120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute episode.date_sortie';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE episode ADD date_sortie DATE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE episode DROP COLUMN date_sortie');
    }
}
