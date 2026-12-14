<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Partie sociale : amis, chat entre amis, commentaires, favoris.
 *
 * Écrit à la main pour SQL Server à partir du diagnostic de la base (sql/diagnostic-social.sql), sur le modèle
 * de ce que génère Doctrine (mêmes noms IDX_/FK_), puis complété par ce que Doctrine ne sait pas faire :
 *  - contraintes CHECK : une seule cible par commentaire / favori, pas d'amitié avec soi-même ;
 *  - trigger TR_favori_max_3 : 3 favoris maximum par type et par profil, même en cas de double clic ;
 *  - reprise des données : les 80 messages existants (71 paires de profils) deviennent 71 amitiés
 *    acceptées, sinon ces conversations seraient devenues invisibles (le chat est réservé aux amis).
 *
 * Doctrine ne lit ni les CHECK ni les triggers : un futur make:migration ne les supprimera pas.
 */
final class Version20261214100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Amis (amitie), chat (message.lu), commentaires (episode/chapitre/saison), favoris (max 3 par type)';
    }

    public function up(Schema $schema): void
    {
        // ---------------------------------------------------------------- Amitiés
        $this->addSql('CREATE TABLE amitie (id INT IDENTITY NOT NULL, demandeur_id INT NOT NULL, receveur_id INT NOT NULL, statut NVARCHAR(20) NOT NULL, date_demande DATETIME2(6) NOT NULL, date_reponse DATETIME2(6), PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_AMITIE_PAIRE ON amitie (demandeur_id, receveur_id) WHERE demandeur_id IS NOT NULL AND receveur_id IS NOT NULL');
        $this->addSql('CREATE INDEX IDX_8FF9F39C95A6EE59 ON amitie (demandeur_id)');
        $this->addSql('CREATE INDEX IDX_8FF9F39CB967E626 ON amitie (receveur_id)');
        $this->addSql('ALTER TABLE amitie ADD CONSTRAINT FK_8FF9F39C95A6EE59 FOREIGN KEY (demandeur_id) REFERENCES profil (id)');
        $this->addSql('ALTER TABLE amitie ADD CONSTRAINT FK_8FF9F39CB967E626 FOREIGN KEY (receveur_id) REFERENCES profil (id)');
        $this->addSql('ALTER TABLE amitie ADD CONSTRAINT CK_amitie_pas_soi_meme CHECK (demandeur_id <> receveur_id)');
        $this->addSql("ALTER TABLE amitie ADD CONSTRAINT CK_amitie_statut CHECK (statut IN ('en_attente', 'acceptee'))");

        // ---------------------------------------------------------------- Chat : messages lus / non lus
        $this->addSql('ALTER TABLE message ADD lu BIT NOT NULL CONSTRAINT DF_message_lu DEFAULT 0');
        // Les anciens messages sont considérés comme lus (sinon tout le monde aurait des notifications fantômes).
        $this->addSql('UPDATE message SET lu = 1');
        // Index pour compter vite les non-lus d'un destinataire (pastille du menu, à chaque page).
        $this->addSql('CREATE INDEX IDX_MESSAGE_NON_LUS ON message (id_profil_envoyer_id, lu)');

        // Reprise : chaque paire de profils qui a déjà échangé devient une amitié acceptée.
        // Le demandeur est l'auteur du tout premier message de la paire.
        $this->addSql(<<<'SQL'
            INSERT INTO amitie (demandeur_id, receveur_id, statut, date_demande, date_reponse)
            SELECT p.id_profil_id, p.id_profil_envoyer_id, 'acceptee', p.date_message, p.date_message
            FROM (
                SELECT id_profil_id, id_profil_envoyer_id, date_message,
                       ROW_NUMBER() OVER (
                           PARTITION BY IIF(id_profil_id < id_profil_envoyer_id, id_profil_id, id_profil_envoyer_id),
                                        IIF(id_profil_id < id_profil_envoyer_id, id_profil_envoyer_id, id_profil_id)
                           ORDER BY date_message, id) AS rang
                FROM message
                WHERE id_profil_id IS NOT NULL
                  AND id_profil_envoyer_id IS NOT NULL
                  AND id_profil_id <> id_profil_envoyer_id
            ) p
            WHERE p.rang = 1
            SQL);

        // ---------------------------------------------------------------- Commentaires
        $this->addSql('CREATE TABLE commentaire (id INT IDENTITY NOT NULL, auteur_id INT NOT NULL, episode_id INT, chapitre_id INT, saison_id INT, contenu NVARCHAR(1000) NOT NULL, date_commentaire DATETIME2(6) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_67F068BC60BB6FE6 ON commentaire (auteur_id)');
        $this->addSql('CREATE INDEX IDX_67F068BC362B62A0 ON commentaire (episode_id)');
        $this->addSql('CREATE INDEX IDX_67F068BC1FBEEF7B ON commentaire (chapitre_id)');
        $this->addSql('CREATE INDEX IDX_67F068BCF965414C ON commentaire (saison_id)');
        $this->addSql('ALTER TABLE commentaire ADD CONSTRAINT FK_67F068BC60BB6FE6 FOREIGN KEY (auteur_id) REFERENCES profil (id)');
        $this->addSql('ALTER TABLE commentaire ADD CONSTRAINT FK_67F068BC362B62A0 FOREIGN KEY (episode_id) REFERENCES episode (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE commentaire ADD CONSTRAINT FK_67F068BC1FBEEF7B FOREIGN KEY (chapitre_id) REFERENCES chapitre (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE commentaire ADD CONSTRAINT FK_67F068BCF965414C FOREIGN KEY (saison_id) REFERENCES saison (id) ON DELETE CASCADE');
        $this->addSql(<<<'SQL'
            ALTER TABLE commentaire ADD CONSTRAINT CK_commentaire_une_cible CHECK (
                IIF(episode_id IS NULL, 0, 1) + IIF(chapitre_id IS NULL, 0, 1) + IIF(saison_id IS NULL, 0, 1) = 1
            )
            SQL);
        $this->addSql('ALTER TABLE commentaire ADD CONSTRAINT CK_commentaire_contenu CHECK (LEN(contenu) >= 2)');

        // ---------------------------------------------------------------- Favoris
        $this->addSql('CREATE TABLE favori (id INT IDENTITY NOT NULL, profil_id INT NOT NULL, episode_id INT, personnage_id INT, musique_id INT, date_ajout DATETIME2(6) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_FAVORI_EPISODE ON favori (profil_id, episode_id) WHERE profil_id IS NOT NULL AND episode_id IS NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_FAVORI_PERSONNAGE ON favori (profil_id, personnage_id) WHERE profil_id IS NOT NULL AND personnage_id IS NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_FAVORI_MUSIQUE ON favori (profil_id, musique_id) WHERE profil_id IS NOT NULL AND musique_id IS NOT NULL');
        $this->addSql('CREATE INDEX IDX_EF85A2CC275ED078 ON favori (profil_id)');
        $this->addSql('CREATE INDEX IDX_EF85A2CC362B62A0 ON favori (episode_id)');
        $this->addSql('CREATE INDEX IDX_EF85A2CC5E315342 ON favori (personnage_id)');
        $this->addSql('CREATE INDEX IDX_EF85A2CC25E254A1 ON favori (musique_id)');
        $this->addSql('ALTER TABLE favori ADD CONSTRAINT FK_EF85A2CC275ED078 FOREIGN KEY (profil_id) REFERENCES profil (id)');
        $this->addSql('ALTER TABLE favori ADD CONSTRAINT FK_EF85A2CC362B62A0 FOREIGN KEY (episode_id) REFERENCES episode (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE favori ADD CONSTRAINT FK_EF85A2CC5E315342 FOREIGN KEY (personnage_id) REFERENCES personnage (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE favori ADD CONSTRAINT FK_EF85A2CC25E254A1 FOREIGN KEY (musique_id) REFERENCES musique (id) ON DELETE CASCADE');
        $this->addSql(<<<'SQL'
            ALTER TABLE favori ADD CONSTRAINT CK_favori_une_cible CHECK (
                IIF(episode_id IS NULL, 0, 1) + IIF(personnage_id IS NULL, 0, 1) + IIF(musique_id IS NULL, 0, 1) = 1
            )
            SQL);

        // Garde-fou en base : au-delà de 3 favoris d'un même type, l'insertion est annulée.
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
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TRIGGER TR_favori_max_3');
        $this->addSql('DROP TABLE favori');
        $this->addSql('DROP TABLE commentaire');
        $this->addSql('DROP TABLE amitie');
        $this->addSql('DROP INDEX IDX_MESSAGE_NON_LUS ON message');
        $this->addSql('ALTER TABLE message DROP CONSTRAINT DF_message_lu');
        $this->addSql('ALTER TABLE message DROP COLUMN lu');
    }
}
