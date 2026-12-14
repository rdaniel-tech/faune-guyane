-- Textes de présentation des milieux (à importer après install.php).
-- Ils ne remplacent jamais un texte déjà rédigé : seuls les champs vides sont remplis.
-- mysql --default-character-set=utf8mb4 -u faune -pfaune_mdp faune < donnees_milieux.sql

INSERT IGNORE INTO milieux (nom) VALUES ('Littoral');

UPDATE milieux SET
    description = 'La forêt amazonienne recouvre environ 96 % de la Guyane, soit plus de 8 millions d''hectares. C''est un milieu en étages : la canopée, haute et touffue, où vivent singes, oiseaux et paresseux ; le sous-bois sombre et humide, que parcourent tapirs et félins ; et le sol couvert de feuilles, où s''activent insectes et fourmis.

Les pluies y sont très abondantes, et les cours d''eau qui la traversent servent de routes aux animaux comme aux habitants. Une grande partie de la forêt reste difficile d''accès, ce qui explique qu''elle conserve encore beaucoup de mystères.',
    fait_cle = 'La forêt couvre environ 96 % du territoire guyanais.'
WHERE nom = 'Forêt' AND description IS NULL;

UPDATE milieux SET
    description = 'La mangrove est une forêt qui pousse les pieds dans l''eau salée, le long de la côte, là où la marée monte et descend. En Guyane, elle ne compte que quelques espèces d''arbres, dont les palétuviers Avicennia au bord de la mer.

Leurs racines retiennent la vase et abritent crabes, poissons et crevettes, ce qui attire des oiseaux comme l''ibis rouge. La mangrove n''est pas figée : la vase apportée par l''Amazone se déplace le long de la côte en bancs. La mangrove s''installe sur les nouveaux bancs, puis recule quand ils s''érodent.',
    fait_cle = 'La côte guyanaise fait partie de la plus longue côte vaseuse du monde, entre l''Amazone et l''Orénoque (environ 1 200 km).'
WHERE nom = 'Mangrove' AND description IS NULL;

UPDATE milieux SET
    description = 'Les cours d''eau de Guyane coulent du sud vers le nord jusqu''à l''océan Atlantique. Le Maroni, à l''ouest, mesure environ 520 km et sert de frontière avec le Suriname ; l''Oyapock marque la frontière avec le Brésil, à l''est.

Les fleuves sont entrecoupés de rapides, appelés sauts, et bordés de forêt. Ils sont indispensables aux caïmans, aux loutres, aux poissons et aux oiseaux pêcheurs, et ils donnent accès à l''intérieur du pays.',
    fait_cle = 'Le Maroni mesure environ 520 km et sépare la Guyane du Suriname.'
WHERE nom = 'Rivière' AND description IS NULL;

UPDATE milieux SET
    description = 'Les savanes sont des plaines d''herbes de la plaine côtière, surtout entre Cayenne et Organabo. Elles sont parsemées d''îlots de forêt et de palmiers bâches le long des criques, et passent de zones sèches à des zones inondées selon la saison.

Ce milieu ouvert accueille des rapaces, des oiseaux de marais et de nombreux insectes. Il est fragile : il se trouve sur la zone la plus peuplée de Guyane.',
    fait_cle = 'Les savanes littorales forment une bande d''environ 150 km de long et couvrent environ 75 000 hectares.'
WHERE nom = 'Savane' AND description IS NULL;

UPDATE milieux SET
    description = 'Le littoral est la bande de terre au contact de l''océan Atlantique : plages de sable, vasières et estuaires. C''est aussi là que vit la majorité des habitants de la Guyane.

Des tortues marines, dont la tortue luth, viennent y pondre. À marée basse, les vasières nourrissent de nombreux oiseaux de rivage. La côte change sans cesse, car les bancs de vase venus de l''Amazone la remodèlent.',
    fait_cle = 'La côte guyanaise est remodelée en permanence par les bancs de vase de l''Amazone.'
WHERE nom = 'Littoral' AND description IS NULL;
