-- Mangas et chapitres (Serie2Ouf) – à exécuter une seule fois.
-- 1) ajoute les mangas qui manquent dans la table livre ;
-- 2) ajoute les chapitres manquants jusqu'au vrai nombre de chapitres.
-- Les chapitres déjà présents (et leurs notes) ne sont pas touchés.
-- Dates : le 1er et le dernier chapitre sont réels, les dates entre les deux sont réparties régulièrement.
-- Mangas encore en cours au 9 décembre 2026 (nombre approximatif) :
--   Hunter x Hunter, Spy x Family, Black Clover, Blue Lock, One Punch Man, Frieren, Dandadan, Made in Abyss.
SET NOCOUNT ON;
BEGIN TRANSACTION;

DECLARE @m TABLE (titre NVARCHAR(255), debut DATE, fin DATE, nb INT);
INSERT INTO @m (titre, debut, fin, nb) VALUES
    (N'One Piece', '1997-07-22', '2026-12-06', 1201),
    (N'Naruto', '1999-09-21', '2014-11-10', 700),
    (N'L''Attaque des Titans', '2009-09-09', '2021-04-09', 139),
    (N'Demon Slayer', '2016-02-15', '2020-05-18', 205),
    (N'Jujutsu Kaisen', '2018-03-05', '2024-09-30', 271),
    (N'My Hero Academia', '2014-07-07', '2024-08-05', 430),
    (N'Death Note', '2003-12-01', '2006-05-15', 108),
    (N'Bleach', '2001-08-07', '2016-08-22', 686),
    (N'Hunter x Hunter', '1998-03-03', '2024-12-09', 410),
    (N'Chainsaw Man', '2018-12-03', '2026-03-24', 232),
    (N'Spy x Family', '2019-03-25', '2026-12-06', 147),
    (N'Dragon Ball', '1984-11-20', '1995-06-05', 519),
    (N'Fullmetal Alchemist', '2001-07-12', '2010-06-12', 108),
    (N'Black Clover', '2015-02-16', '2026-11-30', 385),
    (N'Blue Lock', '2018-08-01', '2026-12-02', 371),
    (N'Vinland Saga', '2005-04-13', '2025-07-25', 220),
    (N'Oshi no Ko', '2020-04-23', '2024-11-14', 166),
    (N'Haikyu!!', '2012-02-20', '2020-07-20', 402),
    (N'Tokyo Ghoul', '2011-09-08', '2014-09-18', 143),
    (N'One Punch Man', '2012-06-14', '2026-11-20', 215),
    (N'Mob Psycho 100', '2012-04-18', '2017-12-22', 101),
    (N'Fairy Tail', '2006-08-02', '2017-07-26', 545),
    (N'Dr. Stone', '2017-03-06', '2022-03-07', 232),
    (N'The Promised Neverland', '2016-08-01', '2020-06-15', 181),
    (N'Fire Force', '2015-09-23', '2022-02-23', 304),
    (N'Frieren', '2020-04-28', '2026-11-25', 150),
    (N'Dandadan', '2021-04-06', '2026-12-01', 225),
    (N'Kaguya-sama: Love is War', '2015-05-19', '2022-11-02', 281),
    (N'Your Lie in April', '2011-04-06', '2015-02-06', 44),
    (N'Assassination Classroom', '2012-07-02', '2016-03-25', 180),
    (N'Tokyo Revengers', '2017-03-01', '2022-11-16', 278),
    (N'Hell''s Paradise', '2018-01-22', '2021-01-25', 127),
    (N'Mashle', '2020-01-27', '2023-07-03', 162),
    (N'Made in Abyss', '2012-10-20', '2026-11-20', 73),
    (N'Gintama', '2003-12-08', '2019-06-20', 704),
    (N'Erased', '2012-06-04', '2016-03-04', 44),
    (N'Solo Leveling', '2018-03-04', '2021-12-29', 179);

INSERT INTO livre (titre)
SELECT m.titre FROM @m m
WHERE NOT EXISTS (SELECT 1 FROM livre l WHERE l.titre = m.titre);

WITH n AS (
    SELECT 1 AS i
    UNION ALL
    SELECT i + 1 FROM n WHERE i < 1201
)
INSERT INTO chapitre (date_sortie, num_chapitre, id_livre_id)
SELECT
    DATEADD(day, CASE WHEN m.nb > 1 THEN (n.i - 1) * DATEDIFF(day, m.debut, m.fin) / (m.nb - 1) ELSE 0 END, m.debut),
    n.i,
    l.id
FROM @m m
INNER JOIN livre l ON l.titre = m.titre
INNER JOIN n ON n.i <= m.nb
WHERE NOT EXISTS (SELECT 1 FROM chapitre c WHERE c.id_livre_id = l.id AND c.num_chapitre = n.i)
OPTION (MAXRECURSION 0);

COMMIT;
-- Total visé : 37 mangas, 10868 chapitres.
