<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Correctifs : prix en DECIMAL(10,2), heure des messages, suppression de profil.role_profil (doublon de roles).
 *
 * Sur SQL Server, une colonne qui a une valeur par défaut ne peut pas changer de type tant que
 * sa contrainte DEFAULT existe : on la retire (quel que soit son nom), on modifie, puis on la remet.
 */
final class Version20261210140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Prix en DECIMAL(10,2), message.date_message avec l\'heure, suppression de profil.role_profil';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE produit ALTER COLUMN prix_produit NUMERIC(10, 2) NOT NULL');

        $this->supprimerDefaut('ligne_commande', 'prix_unitaire');
        $this->addSql('ALTER TABLE ligne_commande ALTER COLUMN prix_unitaire NUMERIC(10, 2) NOT NULL');
        $this->addSql('ALTER TABLE ligne_commande ADD CONSTRAINT DF_ligne_commande_prix_unitaire DEFAULT 0 FOR prix_unitaire');

        $this->addSql('ALTER TABLE message ALTER COLUMN date_message DATETIME2(6) NOT NULL');

        $this->supprimerDefaut('profil', 'role_profil');
        $this->addSql('ALTER TABLE profil DROP COLUMN role_profil');
    }

    public function down(Schema $schema): void
    {
        $this->addSql("ALTER TABLE profil ADD role_profil NVARCHAR(255) NOT NULL CONSTRAINT DF_profil_role_profil DEFAULT 'ROLE_USER'");
        $this->addSql('ALTER TABLE message ALTER COLUMN date_message DATE NOT NULL');
        $this->supprimerDefaut('ligne_commande', 'prix_unitaire');
        $this->addSql('ALTER TABLE ligne_commande ALTER COLUMN prix_unitaire DOUBLE PRECISION NOT NULL');
        $this->addSql('ALTER TABLE ligne_commande ADD CONSTRAINT DF_ligne_commande_prix_unitaire DEFAULT 0 FOR prix_unitaire');
        $this->addSql('ALTER TABLE produit ALTER COLUMN prix_produit DOUBLE PRECISION NOT NULL');
    }

    /** Supprime la contrainte DEFAULT d'une colonne, quel que soit son nom (s'il y en a une). */
    private function supprimerDefaut(string $table, string $colonne): void
    {
        $this->addSql(<<<SQL
            DECLARE @df NVARCHAR(256);
            SELECT @df = dc.name FROM sys.default_constraints dc
                INNER JOIN sys.columns c ON c.default_object_id = dc.object_id
                WHERE dc.parent_object_id = OBJECT_ID('$table') AND c.name = '$colonne';
            IF @df IS NOT NULL EXEC('ALTER TABLE $table DROP CONSTRAINT [' + @df + ']');
            SQL);
    }
}
