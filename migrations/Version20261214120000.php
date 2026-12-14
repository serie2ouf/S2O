<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Favoris étendus aux séries, saisons et chapitres (toujours 3 maximum par type),
 * et lien YouTube facultatif sur chaque musique.
 *
 * À lancer après Version20261214100000 (Doctrine les enchaîne dans l'ordre).
 */
final class Version20261214120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Favoris : séries, saisons, chapitres (3 max par type) ; musique.lien_youtube';
    }

    public function up(Schema $schema): void
    {
        // ---------------------------------------------------------------- Nouvelles cibles de favoris
        $this->addSql('ALTER TABLE favori ADD serie_id INT');
        $this->addSql('ALTER TABLE favori ADD saison_id INT');
        $this->addSql('ALTER TABLE favori ADD chapitre_id INT');

        $this->addSql('CREATE UNIQUE INDEX UNIQ_FAVORI_SERIE ON favori (profil_id, serie_id) WHERE profil_id IS NOT NULL AND serie_id IS NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_FAVORI_SAISON ON favori (profil_id, saison_id) WHERE profil_id IS NOT NULL AND saison_id IS NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_FAVORI_CHAPITRE ON favori (profil_id, chapitre_id) WHERE profil_id IS NOT NULL AND chapitre_id IS NOT NULL');
        $this->addSql('CREATE INDEX IDX_EF85A2CCD94388BD ON favori (serie_id)');
        $this->addSql('CREATE INDEX IDX_EF85A2CCF965414C ON favori (saison_id)');
        $this->addSql('CREATE INDEX IDX_EF85A2CC1FBEEF7B ON favori (chapitre_id)');
        $this->addSql('ALTER TABLE favori ADD CONSTRAINT FK_EF85A2CCD94388BD FOREIGN KEY (serie_id) REFERENCES serie (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE favori ADD CONSTRAINT FK_EF85A2CCF965414C FOREIGN KEY (saison_id) REFERENCES saison (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE favori ADD CONSTRAINT FK_EF85A2CC1FBEEF7B FOREIGN KEY (chapitre_id) REFERENCES chapitre (id) ON DELETE CASCADE');

        // Toujours exactement UNE cible par favori, parmi les 6 possibles.
        $this->addSql('ALTER TABLE favori DROP CONSTRAINT CK_favori_une_cible');
        $this->addSql(<<<'SQL'
            ALTER TABLE favori ADD CONSTRAINT CK_favori_une_cible CHECK (
                IIF(serie_id IS NULL, 0, 1) + IIF(saison_id IS NULL, 0, 1) + IIF(episode_id IS NULL, 0, 1)
              + IIF(chapitre_id IS NULL, 0, 1) + IIF(personnage_id IS NULL, 0, 1) + IIF(musique_id IS NULL, 0, 1) = 1
            )
            SQL);

        // Le trigger compte maintenant les 6 types séparément (3 max chacun).
        $this->addSql('DROP TRIGGER TR_favori_max_3');
        $this->addSql(<<<'SQL'
            CREATE TRIGGER TR_favori_max_3 ON favori AFTER INSERT, UPDATE AS
            BEGIN
                SET NOCOUNT ON;
                IF EXISTS (
                    SELECT 1
                    FROM favori f
                    WHERE f.profil_id IN (SELECT profil_id FROM inserted)
                    GROUP BY f.profil_id,
                             CASE WHEN f.serie_id IS NOT NULL THEN 1
                                  WHEN f.saison_id IS NOT NULL THEN 2
                                  WHEN f.episode_id IS NOT NULL THEN 3
                                  WHEN f.chapitre_id IS NOT NULL THEN 4
                                  WHEN f.personnage_id IS NOT NULL THEN 5
                                  ELSE 6 END
                    HAVING COUNT(*) > 3
                )
                    THROW 50001, 'Maximum 3 favoris par type (serie, saison, episode, chapitre, personnage, musique).', 1;
            END
            SQL);

        // ---------------------------------------------------------------- Musique : lien YouTube
        $this->addSql('ALTER TABLE musique ADD lien_youtube NVARCHAR(255)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE musique DROP COLUMN lien_youtube');

        // On retire les favoris des nouveaux types avant de revenir à 3 types.
        $this->addSql('DELETE FROM favori WHERE serie_id IS NOT NULL OR saison_id IS NOT NULL OR chapitre_id IS NOT NULL');

        $this->addSql('DROP TRIGGER TR_favori_max_3');
        $this->addSql(<<<'SQL'
            CREATE TRIGGER TR_favori_max_3 ON favori AFTER INSERT, UPDATE AS
            BEGIN
                SET NOCOUNT ON;
                IF EXISTS (
                    SELECT 1
                    FROM favori f
                    WHERE f.profil_id IN (SELECT profil_id FROM inserted)
                    GROUP BY f.profil_id,
                             CASE WHEN f.episode_id IS NOT NULL THEN 1
                                  WHEN f.personnage_id IS NOT NULL THEN 2
                                  ELSE 3 END
                    HAVING COUNT(*) > 3
                )
                    THROW 50001, 'Maximum 3 favoris par type (episode, personnage, musique).', 1;
            END
            SQL);

        $this->addSql('ALTER TABLE favori DROP CONSTRAINT CK_favori_une_cible');
        $this->addSql(<<<'SQL'
            ALTER TABLE favori ADD CONSTRAINT CK_favori_une_cible CHECK (
                IIF(episode_id IS NULL, 0, 1) + IIF(personnage_id IS NULL, 0, 1) + IIF(musique_id IS NULL, 0, 1) = 1
            )
            SQL);

        $this->addSql('ALTER TABLE favori DROP CONSTRAINT FK_EF85A2CCD94388BD');
        $this->addSql('ALTER TABLE favori DROP CONSTRAINT FK_EF85A2CCF965414C');
        $this->addSql('ALTER TABLE favori DROP CONSTRAINT FK_EF85A2CC1FBEEF7B');
        $this->addSql('DROP INDEX UNIQ_FAVORI_SERIE ON favori');
        $this->addSql('DROP INDEX UNIQ_FAVORI_SAISON ON favori');
        $this->addSql('DROP INDEX UNIQ_FAVORI_CHAPITRE ON favori');
        $this->addSql('DROP INDEX IDX_EF85A2CCD94388BD ON favori');
        $this->addSql('DROP INDEX IDX_EF85A2CCF965414C ON favori');
        $this->addSql('DROP INDEX IDX_EF85A2CC1FBEEF7B ON favori');
        $this->addSql('ALTER TABLE favori DROP COLUMN serie_id');
        $this->addSql('ALTER TABLE favori DROP COLUMN saison_id');
        $this->addSql('ALTER TABLE favori DROP COLUMN chapitre_id');
    }
}
