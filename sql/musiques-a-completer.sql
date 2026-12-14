/* =====================================================================
   S2O - Liste des musiques, pour compléter la durée et le lien YouTube.
   Lecture seule. À lancer APRÈS la migration Version20261214120000.

   SSMS : F5, puis Ctrl+A dans la grille > clic droit > "Copier avec en-têtes",
   et coller le résultat dans la conversation.
   ===================================================================== */
USE [serie2ouf];
GO

SELECT m.id,
       s.nom_serie            AS serie,
       m.nom_musique          AS titre,
       m.compositeur_musique  AS compositeur,
       YEAR(m.annee_sortie)   AS annee,
       m.duree_secondes,
       m.lien_youtube
FROM musique m
LEFT JOIN serie s ON s.id = m.id_serie_id
ORDER BY s.nom_serie, m.id;
