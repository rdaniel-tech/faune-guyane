-- Catégories et caractéristiques des animaux d'exemple (à importer après install.php)
-- mysql --default-character-set=utf8mb4 -u faune -pfaune_mdp faune < donnees_categories.sql

INSERT IGNORE INTO caracteristiques (nom) VALUES ('Nocturne'), ('Aquatique'), ('Arboricole'), ('Venimeux ou toxique');

UPDATE animaux SET categorie = 'Mammifère' WHERE nom IN ('Jaguar', 'Puma', 'Ocelot', 'Fourmilier géant', 'Tamandua', 'Paresseux à deux doigts', 'Paresseux à trois doigts', 'Tatou géant', 'Capybara', 'Agouti', 'Pécari à collier', 'Tapir (maïpouri)', 'Loutre géante', 'Coati roux', 'Singe hurleur roux', 'Singe araignée noir', 'Lamantin des Caraïbes', 'Dauphin de Guyane');
UPDATE animaux SET categorie = 'Oiseau' WHERE nom IN ('Ibis rouge', 'Toucan', 'Ara rouge', 'Ara bleu', 'Hocco alector', 'Coq-de-roche orange', 'Harpie féroce', 'Urubu roi', 'Hoazin huppé', 'Spatule rose', 'Picolette');
UPDATE animaux SET categorie = 'Reptile' WHERE nom IN ('Caïman noir', 'Caïman à lunettes', 'Anaconda vert', 'Boa constricteur', 'Iguane vert', 'Tortue luth', 'Matamata');
UPDATE animaux SET categorie = 'Amphibien' WHERE nom IN ('Dendrobate bleu');
UPDATE animaux SET categorie = 'Poisson' WHERE nom IN ('Atipa');
UPDATE animaux SET categorie = 'Insecte' WHERE nom IN ('Morpho bleu', 'Scarabée Hercule', 'Fourmi manioc');
UPDATE animaux SET categorie = 'Arachnide' WHERE nom IN ('Mygale goliath');
UPDATE animaux SET categorie = 'Crustacé' WHERE nom IN ('Crabe violoniste');

INSERT IGNORE INTO animal_caracteristique (animal_id, caracteristique_id)
SELECT a.id, c.id
FROM (
    SELECT 'Ocelot' AS an, 'Nocturne' AS cn
    UNION ALL SELECT 'Tatou géant', 'Nocturne'
    UNION ALL SELECT 'Paresseux à deux doigts', 'Nocturne'
    UNION ALL SELECT 'Mygale goliath', 'Nocturne'
    UNION ALL SELECT 'Boa constricteur', 'Nocturne'
    UNION ALL SELECT 'Tapir (maïpouri)', 'Nocturne'
    UNION ALL SELECT 'Scarabée Hercule', 'Nocturne'
    UNION ALL SELECT 'Lamantin des Caraïbes', 'Aquatique'
    UNION ALL SELECT 'Dauphin de Guyane', 'Aquatique'
    UNION ALL SELECT 'Tortue luth', 'Aquatique'
    UNION ALL SELECT 'Matamata', 'Aquatique'
    UNION ALL SELECT 'Atipa', 'Aquatique'
    UNION ALL SELECT 'Anaconda vert', 'Aquatique'
    UNION ALL SELECT 'Caïman noir', 'Aquatique'
    UNION ALL SELECT 'Caïman à lunettes', 'Aquatique'
    UNION ALL SELECT 'Loutre géante', 'Aquatique'
    UNION ALL SELECT 'Capybara', 'Aquatique'
    UNION ALL SELECT 'Singe hurleur roux', 'Arboricole'
    UNION ALL SELECT 'Singe araignée noir', 'Arboricole'
    UNION ALL SELECT 'Paresseux à deux doigts', 'Arboricole'
    UNION ALL SELECT 'Paresseux à trois doigts', 'Arboricole'
    UNION ALL SELECT 'Tamandua', 'Arboricole'
    UNION ALL SELECT 'Iguane vert', 'Arboricole'
    UNION ALL SELECT 'Dendrobate bleu', 'Venimeux ou toxique'
    UNION ALL SELECT 'Mygale goliath', 'Venimeux ou toxique'
) p
JOIN animaux a ON a.nom = p.an
JOIN caracteristiques c ON c.nom = p.cn;
