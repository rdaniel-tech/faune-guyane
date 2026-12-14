-- Observations d'EXEMPLE (démonstration), attribuées au compte admin et déjà validées.
-- Leur commentaire commence par « Exemple : » pour qu'on ne les prenne pas pour de vraies observations.
-- À supprimer depuis la page Administration > Observations quand tu n'en veux plus.
-- mysql --default-character-set=utf8mb4 -u faune -pfaune_mdp faune < donnees_observations.sql

INSERT INTO observations (utilisateur_id, animal_id, commune, date_observation, commentaire, statut)
SELECT u.id, a.id, p.commune, p.jour, p.texte, 'validee'
FROM (
    SELECT 'Ibis rouge' AS an, 'Kourou' AS commune, '2026-11-18' AS jour, 'Exemple : un groupe sur la vasière à marée basse.' AS texte
    UNION ALL SELECT 'Ara rouge', 'Cayenne', '2026-11-22', 'Exemple : deux oiseaux dans un arbre du jardin botanique.'
    UNION ALL SELECT 'Caïman noir', 'Sinnamary', '2026-11-25', 'Exemple : repéré au bord d''un marais, de nuit.'
    UNION ALL SELECT 'Paresseux à trois doigts', 'Saül', '2026-12-01', 'Exemple : immobile dans un cécropia.'
    UNION ALL SELECT 'Singe hurleur roux', 'Régina', '2026-12-03', 'Exemple : entendu à plusieurs kilomètres au lever du jour.'
    UNION ALL SELECT 'Tortue luth', 'Awala-Yalimapo', '2026-12-05', 'Exemple : une femelle venue pondre sur la plage.'
    UNION ALL SELECT 'Dendrobate bleu', 'Saint-Georges', '2026-12-07', 'Exemple : sur un tronc humide près d''une crique.'
    UNION ALL SELECT 'Toucan', 'Macouria', '2026-12-09', 'Exemple : un couple en train de se nourrir de fruits.'
) p
JOIN animaux a ON a.nom = p.an
JOIN utilisateurs u ON u.pseudo = 'admin'
WHERE NOT EXISTS (
    SELECT 1 FROM observations o
    WHERE o.utilisateur_id = u.id AND o.animal_id = a.id AND o.commune = p.commune AND o.date_observation = p.jour
);
