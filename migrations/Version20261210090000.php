<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Boutique (panier, fiche goodie), notes des musiques, chapitres datés.
 *
 * SQL généré par le comparateur Doctrine pour SQL Server, puis complété :
 *  - contraintes DEFAULT nommées (plus simples à supprimer ensuite) ;
 *  - reprise des données existantes (prix des lignes de commande, stock de départ).
 */
final class Version20261210090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Goodies (stock, tailles, description longue), commandes (prix figé, statut), notes des musiques, chapitres (titre, date nullable), musique.duree_secondes';
    }

    public function up(Schema $schema): void
    {
        // --- Notes des musiques
        $this->addSql('CREATE TABLE noter_musiques (id INT IDENTITY NOT NULL, note INT NOT NULL, id_musique_id INT NOT NULL, id_profil_id INT NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_NOTE_MUSIQUE_PROFIL ON noter_musiques (id_musique_id, id_profil_id) WHERE id_musique_id IS NOT NULL AND id_profil_id IS NOT NULL');
        $this->addSql('CREATE INDEX IDX_5AF305658068D476 ON noter_musiques (id_musique_id)');
        $this->addSql('CREATE INDEX IDX_5AF30565A76B6C5F ON noter_musiques (id_profil_id)');
        $this->addSql('ALTER TABLE noter_musiques ADD CONSTRAINT FK_5AF305658068D476 FOREIGN KEY (id_musique_id) REFERENCES musique (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE noter_musiques ADD CONSTRAINT FK_5AF30565A76B6C5F FOREIGN KEY (id_profil_id) REFERENCES profil (id)');

        // --- Goodies
        $this->addSql('ALTER TABLE produit ADD stock INT NOT NULL CONSTRAINT DF_produit_stock DEFAULT 0');
        $this->addSql('ALTER TABLE produit ADD tailles VARCHAR(MAX)');
        $this->addSql('ALTER TABLE produit ALTER COLUMN desc_produit NVARCHAR(4000) NOT NULL');
        // Stock de départ pour les goodies déjà en base (sinon ils apparaîtraient tous « en rupture »). À ajuster.
        $this->addSql('UPDATE produit SET stock = 10');

        // --- Commandes
        $this->addSql("ALTER TABLE commande ADD statut NVARCHAR(30) NOT NULL CONSTRAINT DF_commande_statut DEFAULT 'validee'");
        $this->addSql('ALTER TABLE commande ALTER COLUMN date_commande DATETIME2(6) NOT NULL');
        $this->addSql('ALTER TABLE ligne_commande ADD prix_unitaire DOUBLE PRECISION NOT NULL CONSTRAINT DF_ligne_commande_prix_unitaire DEFAULT 0');
        $this->addSql('ALTER TABLE ligne_commande ADD taille NVARCHAR(20)');
        // Les anciennes lignes prennent le prix actuel du produit.
        $this->addSql('UPDATE lc SET lc.prix_unitaire = p.prix_produit FROM ligne_commande lc INNER JOIN produit p ON p.id = lc.id_produit_id');

        // --- Manga : chapitres datés et titrés, image du livre
        $this->addSql('ALTER TABLE livre ADD image_livre NVARCHAR(255)');
        $this->addSql('ALTER TABLE chapitre ADD titre_chapitre NVARCHAR(255)');
        $this->addSql('ALTER TABLE chapitre ALTER COLUMN date_sortie DATE');

        // --- Musique : la durée était dans une colonne DATE (l'heure était perdue, donc toujours 0).
        $this->addSql('ALTER TABLE musique ADD duree_secondes INT');
        $this->addSql('ALTER TABLE musique DROP COLUMN duree');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE musique ADD duree DATE NOT NULL CONSTRAINT DF_musique_duree DEFAULT \'1900-01-01\'');
        $this->addSql('ALTER TABLE musique DROP CONSTRAINT DF_musique_duree');
        $this->addSql('ALTER TABLE musique DROP COLUMN duree_secondes');

        $this->addSql("UPDATE chapitre SET date_sortie = '1900-01-01' WHERE date_sortie IS NULL");
        $this->addSql('ALTER TABLE chapitre ALTER COLUMN date_sortie DATE NOT NULL');
        $this->addSql('ALTER TABLE chapitre DROP COLUMN titre_chapitre');
        $this->addSql('ALTER TABLE livre DROP COLUMN image_livre');

        $this->addSql('ALTER TABLE ligne_commande DROP COLUMN taille');
        $this->addSql('ALTER TABLE ligne_commande DROP CONSTRAINT DF_ligne_commande_prix_unitaire');
        $this->addSql('ALTER TABLE ligne_commande DROP COLUMN prix_unitaire');
        $this->addSql('ALTER TABLE commande ALTER COLUMN date_commande DATE NOT NULL');
        $this->addSql('ALTER TABLE commande DROP CONSTRAINT DF_commande_statut');
        $this->addSql('ALTER TABLE commande DROP COLUMN statut');

        $this->addSql('ALTER TABLE produit ALTER COLUMN desc_produit NVARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE produit DROP COLUMN tailles');
        $this->addSql('ALTER TABLE produit DROP CONSTRAINT DF_produit_stock');
        $this->addSql('ALTER TABLE produit DROP COLUMN stock');

        $this->addSql('ALTER TABLE noter_musiques DROP CONSTRAINT FK_5AF305658068D476');
        $this->addSql('ALTER TABLE noter_musiques DROP CONSTRAINT FK_5AF30565A76B6C5F');
        $this->addSql('DROP TABLE noter_musiques');
    }
}
