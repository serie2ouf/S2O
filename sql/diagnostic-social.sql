/* =====================================================================
   S2O - Diagnostic AVANT l'ajout de : amis, chat entre amis,
   commentaires (episode / chapitre / saison), favoris (max 3).

   Lecture seule : ce script ne modifie RIEN dans la base.

   Dans SSMS :
     1. Sélectionner la base du site S2O (menu déroulant en haut)
     2. Exécuter (F5)
     3. Dans la grille de résultats : Ctrl+A, clic droit > "Copier avec en-têtes"
     4. Coller le résultat dans la conversation
   ===================================================================== */
USE [serie2ouf];
GO

SET NOCOUNT ON;

IF OBJECT_ID('tempdb..#diag') IS NOT NULL DROP TABLE #diag;
CREATE TABLE #diag (
    ordre   INT IDENTITY(1,1),
    section NVARCHAR(40),
    objet   NVARCHAR(300),
    detail  NVARCHAR(MAX)
);

/* 0. Contexte : version SQL Server, compatibilité, collation */
INSERT INTO #diag (section, objet, detail)
SELECT '0-contexte', DB_NAME(),
       CONCAT('SQL Server ', CAST(SERVERPROPERTY('ProductVersion') AS NVARCHAR(50)),
              ' | compat ', (SELECT compatibility_level FROM sys.databases WHERE name = DB_NAME()),
              ' | collation ', CAST(DATABASEPROPERTYEX(DB_NAME(), 'Collation') AS NVARCHAR(100)));

/* 1. Migrations Doctrine réellement appliquées sur CETTE base */
IF OBJECT_ID('dbo.doctrine_migration_versions') IS NOT NULL
    INSERT INTO #diag (section, objet, detail)
    SELECT '1-migrations', version, CONVERT(NVARCHAR(30), executed_at, 120)
    FROM dbo.doctrine_migration_versions
    ORDER BY version;
ELSE
    INSERT INTO #diag (section, objet, detail)
    VALUES ('1-migrations', 'doctrine_migration_versions', 'TABLE ABSENTE');

/* 2. Toutes les tables + nombre de lignes */
INSERT INTO #diag (section, objet, detail)
SELECT '2-tables', t.name, CONCAT(SUM(p.rows), ' lignes')
FROM sys.tables t
JOIN sys.partitions p ON p.object_id = t.object_id AND p.index_id IN (0, 1)
WHERE t.is_ms_shipped = 0
GROUP BY t.name
ORDER BY t.name;

/* 3. Colonnes de chaque table (type, taille, NULL, IDENTITY) */
INSERT INTO #diag (section, objet, detail)
SELECT '3-colonnes', t.name,
       STRING_AGG(CONVERT(NVARCHAR(MAX), CONCAT(
           c.name, ' ', ty.name,
           CASE
               WHEN ty.name IN ('nvarchar', 'nchar')
                   THEN CONCAT('(', IIF(c.max_length = -1, 'max', CAST(c.max_length / 2 AS VARCHAR(10))), ')')
               WHEN ty.name IN ('varchar', 'char')
                   THEN CONCAT('(', IIF(c.max_length = -1, 'max', CAST(c.max_length AS VARCHAR(10))), ')')
               WHEN ty.name IN ('decimal', 'numeric')
                   THEN CONCAT('(', c.precision, ',', c.scale, ')')
               ELSE ''
           END,
           IIF(c.is_nullable = 1, ' NULL', ' NOT NULL'),
           IIF(c.is_identity = 1, ' IDENTITY', ''))), ' | ')
       WITHIN GROUP (ORDER BY c.column_id)
FROM sys.tables t
JOIN sys.columns c ON c.object_id = t.object_id
JOIN sys.types ty ON ty.user_type_id = c.user_type_id
WHERE t.is_ms_shipped = 0
GROUP BY t.name
ORDER BY t.name;

/* 4. Clés étrangères (et comportement ON DELETE) */
INSERT INTO #diag (section, objet, detail)
SELECT '4-cles-etrangeres',
       CONCAT(OBJECT_NAME(fk.parent_object_id), '.', pc.name),
       CONCAT('-> ', OBJECT_NAME(fk.referenced_object_id), '.', rc.name,
              ' | ', fk.name, ' | ON DELETE ', fk.delete_referential_action_desc)
FROM sys.foreign_keys fk
JOIN sys.foreign_key_columns fkc ON fkc.constraint_object_id = fk.object_id
JOIN sys.columns pc ON pc.object_id = fkc.parent_object_id     AND pc.column_id = fkc.parent_column_id
JOIN sys.columns rc ON rc.object_id = fkc.referenced_object_id AND rc.column_id = fkc.referenced_column_id
ORDER BY OBJECT_NAME(fk.parent_object_id), pc.name;

/* 5. Index et contraintes UNIQUE (hors clés primaires) */
INSERT INTO #diag (section, objet, detail)
SELECT '5-index',
       CONCAT(OBJECT_NAME(i.object_id), '.', i.name),
       CONCAT(IIF(i.is_unique = 1, 'UNIQUE ', ''), i.type_desc, ' (',
              STRING_AGG(c.name, ', ') WITHIN GROUP (ORDER BY ic.key_ordinal), ')',
              IIF(i.has_filter = 1, CONCAT(' WHERE ', CONVERT(NVARCHAR(4000), i.filter_definition)), ''))
FROM sys.indexes i
JOIN sys.index_columns ic ON ic.object_id = i.object_id AND ic.index_id = i.index_id AND ic.is_included_column = 0
JOIN sys.columns c        ON c.object_id = ic.object_id AND c.column_id = ic.column_id
WHERE OBJECTPROPERTY(i.object_id, 'IsUserTable') = 1
  AND i.is_primary_key = 0
  AND i.type > 0
GROUP BY i.object_id, i.name, i.is_unique, i.type_desc, i.has_filter, CONVERT(NVARCHAR(4000), i.filter_definition)
ORDER BY OBJECT_NAME(i.object_id), i.name;

/* 6. Contraintes CHECK existantes */
INSERT INTO #diag (section, objet, detail)
SELECT '6-check', CONCAT(OBJECT_NAME(parent_object_id), '.', name), definition
FROM sys.check_constraints
ORDER BY OBJECT_NAME(parent_object_id), name;

/* 7. Messages existants : qui envoie à qui, cohérence des données
      (id_profil_id = expéditeur, id_profil_envoyer_id = destinataire d'après l'entité Message) */
IF COL_LENGTH('dbo.message', 'id_profil_id') IS NOT NULL
   AND COL_LENGTH('dbo.message', 'id_profil_envoyer_id') IS NOT NULL
   AND COL_LENGTH('dbo.message', 'contenue_message') IS NOT NULL
    EXEC sp_executesql N'
    INSERT INTO #diag (section, objet, detail)
    SELECT ''7-messages'', ''stats'', CONCAT(
        ''total='', COUNT(*),
        '' | expediteur NULL='',   SUM(IIF(id_profil_id IS NULL, 1, 0)),
        '' | destinataire NULL='', SUM(IIF(id_profil_envoyer_id IS NULL, 1, 0)),
        '' | envoyes a soi-meme='', SUM(IIF(id_profil_id = id_profil_envoyer_id, 1, 0)),
        '' | paires de profils='', COUNT(DISTINCT CONCAT(
              IIF(id_profil_id < id_profil_envoyer_id, id_profil_id, id_profil_envoyer_id), ''-'',
              IIF(id_profil_id < id_profil_envoyer_id, id_profil_envoyer_id, id_profil_id))),
        '' | longueur max='', MAX(LEN(contenue_message)),
        '' | du '', CONVERT(NVARCHAR(19), MIN(date_message), 120),
        '' au '',   CONVERT(NVARCHAR(19), MAX(date_message), 120))
    FROM dbo.message;';
ELSE
    INSERT INTO #diag (section, objet, detail)
    VALUES ('7-messages', 'message', 'colonnes attendues absentes : voir section 3');

/* 8. Profils : volumes, bannis, compteurs de suivi, doublons de pseudo
      (le pseudo servira à rechercher / ajouter un ami) */
IF COL_LENGTH('dbo.profil', 'nom_utilisateur') IS NOT NULL
   AND COL_LENGTH('dbo.profil', 'nb_suivis') IS NOT NULL
   AND COL_LENGTH('dbo.profil', 'nbsuiveur') IS NOT NULL
    EXEC sp_executesql N'
    INSERT INTO #diag (section, objet, detail)
    SELECT ''8-profils'', ''stats'', CONCAT(
        ''total='', COUNT(*),
        '' | bannis='', SUM(IIF(statut = ''banni'', 1, 0)),
        '' | admins='', SUM(IIF(roles LIKE ''%ROLE_ADMIN%'', 1, 0)),
        '' | somme nb_suivis='', SUM(CAST(nb_suivis AS BIGINT)),
        '' | somme nbsuiveur='', SUM(CAST(nbsuiveur AS BIGINT)),
        '' | pseudos vides='', SUM(IIF(LTRIM(RTRIM(ISNULL(nom_utilisateur, ''''))) = '''', 1, 0)),
        '' | pseudo max='', MAX(LEN(nom_utilisateur)))
    FROM dbo.profil;

    INSERT INTO #diag (section, objet, detail)
    SELECT ''8-profils'', CONCAT(''pseudo en double : '', LOWER(nom_utilisateur)), CONCAT(COUNT(*), '' profils'')
    FROM dbo.profil
    GROUP BY LOWER(nom_utilisateur)
    HAVING COUNT(*) > 1;';
ELSE
    INSERT INTO #diag (section, objet, detail)
    VALUES ('8-profils', 'profil', 'colonnes attendues absentes : voir section 3');

/* 9. Tables "sociales" déjà présentes sous un autre nom ? */
INSERT INTO #diag (section, objet, detail)
SELECT '9-deja-existant', t.name, 'nom proche de ami / favori / commentaire / suivi'
FROM sys.tables t
WHERE t.name LIKE '%ami%' OR t.name LIKE '%friend%' OR t.name LIKE '%favori%'
   OR t.name LIKE '%comment%' OR t.name LIKE '%suiv%' OR t.name LIKE '%follow%'
   OR t.name LIKE '%conversation%' OR t.name LIKE '%like%';

/* Résultat unique, à copier-coller */
SELECT section, objet, detail
FROM #diag
ORDER BY ordre;

DROP TABLE #diag;
