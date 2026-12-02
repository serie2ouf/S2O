<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202150522 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE serie_genre (serie_id INT NOT NULL, genre_id INT NOT NULL, PRIMARY KEY (serie_id, genre_id))');
        $this->addSql('CREATE INDEX IDX_4B5C076CD94388BD ON serie_genre (serie_id)');
        $this->addSql('CREATE INDEX IDX_4B5C076C4296D31F ON serie_genre (genre_id)');
        $this->addSql('ALTER TABLE serie_genre ADD CONSTRAINT FK_4B5C076CD94388BD FOREIGN KEY (serie_id) REFERENCES serie (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE serie_genre ADD CONSTRAINT FK_4B5C076C4296D31F FOREIGN KEY (genre_id) REFERENCES genre (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE ligne_commande ADD id_commande_id INT NOT NULL');
        $this->addSql('ALTER TABLE ligne_commande ADD id_produit_id INT NOT NULL');
        $this->addSql('ALTER TABLE ligne_commande ADD CONSTRAINT FK_3170B74B9AF8E3A3 FOREIGN KEY (id_commande_id) REFERENCES commande (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE ligne_commande ADD CONSTRAINT FK_3170B74BAABEFE2C FOREIGN KEY (id_produit_id) REFERENCES produit (id)');
        $this->addSql('CREATE INDEX IDX_3170B74B9AF8E3A3 ON ligne_commande (id_commande_id)');
        $this->addSql('CREATE INDEX IDX_3170B74BAABEFE2C ON ligne_commande (id_produit_id)');
        $this->addSql('ALTER TABLE noter_chapitres ADD id_chapitre_id INT NOT NULL');
        $this->addSql('ALTER TABLE noter_chapitres ADD id_profil_id INT NOT NULL');
        $this->addSql('ALTER TABLE noter_chapitres ADD CONSTRAINT FK_30B533017AC228C FOREIGN KEY (id_chapitre_id) REFERENCES chapitre (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE noter_chapitres ADD CONSTRAINT FK_30B53301A76B6C5F FOREIGN KEY (id_profil_id) REFERENCES profil (id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_NOTE_CHAPITRE_PROFIL ON noter_chapitres (id_chapitre_id, id_profil_id) WHERE id_chapitre_id IS NOT NULL AND id_profil_id IS NOT NULL');
        $this->addSql('CREATE INDEX IDX_30B533017AC228C ON noter_chapitres (id_chapitre_id)');
        $this->addSql('CREATE INDEX IDX_30B53301A76B6C5F ON noter_chapitres (id_profil_id)');
        $this->addSql('ALTER TABLE noter_episodes ADD id_episode_id INT NOT NULL');
        $this->addSql('ALTER TABLE noter_episodes ADD id_profil_id INT NOT NULL');
        $this->addSql('ALTER TABLE noter_episodes ADD CONSTRAINT FK_FE11764293A1E277 FOREIGN KEY (id_episode_id) REFERENCES episode (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE noter_episodes ADD CONSTRAINT FK_FE117642A76B6C5F FOREIGN KEY (id_profil_id) REFERENCES profil (id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_NOTE_EPISODE_PROFIL ON noter_episodes (id_episode_id, id_profil_id) WHERE id_episode_id IS NOT NULL AND id_profil_id IS NOT NULL');
        $this->addSql('CREATE INDEX IDX_FE11764293A1E277 ON noter_episodes (id_episode_id)');
        $this->addSql('CREATE INDEX IDX_FE117642A76B6C5F ON noter_episodes (id_profil_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE SCHEMA db_accessadmin');
        $this->addSql('CREATE SCHEMA db_backupoperator');
        $this->addSql('CREATE SCHEMA db_datareader');
        $this->addSql('CREATE SCHEMA db_datawriter');
        $this->addSql('CREATE SCHEMA db_ddladmin');
        $this->addSql('CREATE SCHEMA db_denydatareader');
        $this->addSql('CREATE SCHEMA db_denydatawriter');
        $this->addSql('CREATE SCHEMA db_owner');
        $this->addSql('CREATE SCHEMA db_securityadmin');
        $this->addSql('ALTER TABLE serie_genre DROP CONSTRAINT FK_4B5C076CD94388BD');
        $this->addSql('ALTER TABLE serie_genre DROP CONSTRAINT FK_4B5C076C4296D31F');
        $this->addSql('DROP TABLE serie_genre');
        $this->addSql('ALTER TABLE ligne_commande DROP CONSTRAINT FK_3170B74B9AF8E3A3');
        $this->addSql('ALTER TABLE ligne_commande DROP CONSTRAINT FK_3170B74BAABEFE2C');
        $this->addSql('DROP INDEX IDX_3170B74B9AF8E3A3 ON ligne_commande');
        $this->addSql('DROP INDEX IDX_3170B74BAABEFE2C ON ligne_commande');
        $this->addSql('ALTER TABLE ligne_commande DROP COLUMN id_commande_id');
        $this->addSql('ALTER TABLE ligne_commande DROP COLUMN id_produit_id');
        $this->addSql('ALTER TABLE noter_chapitres DROP CONSTRAINT FK_30B533017AC228C');
        $this->addSql('ALTER TABLE noter_chapitres DROP CONSTRAINT FK_30B53301A76B6C5F');
        $this->addSql('DROP INDEX UNIQ_NOTE_CHAPITRE_PROFIL ON noter_chapitres');
        $this->addSql('DROP INDEX IDX_30B533017AC228C ON noter_chapitres');
        $this->addSql('DROP INDEX IDX_30B53301A76B6C5F ON noter_chapitres');
        $this->addSql('ALTER TABLE noter_chapitres DROP COLUMN id_chapitre_id');
        $this->addSql('ALTER TABLE noter_chapitres DROP COLUMN id_profil_id');
        $this->addSql('ALTER TABLE noter_episodes DROP CONSTRAINT FK_FE11764293A1E277');
        $this->addSql('ALTER TABLE noter_episodes DROP CONSTRAINT FK_FE117642A76B6C5F');
        $this->addSql('DROP INDEX UNIQ_NOTE_EPISODE_PROFIL ON noter_episodes');
        $this->addSql('DROP INDEX IDX_FE11764293A1E277 ON noter_episodes');
        $this->addSql('DROP INDEX IDX_FE117642A76B6C5F ON noter_episodes');
        $this->addSql('ALTER TABLE noter_episodes DROP COLUMN id_episode_id');
        $this->addSql('ALTER TABLE noter_episodes DROP COLUMN id_profil_id');
    }
}
