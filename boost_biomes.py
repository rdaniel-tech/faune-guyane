#!/usr/bin/env python3
# -*- coding: utf-8 -*-
# À lancer depuis la racine du projet :  python3 boost_biomes.py
# Ajoute une page explicative par milieu (forêt, mangrove, rivière, savane, littoral).
# Si un fichier de ton projet ne ressemble pas à ce que j'attends, le script s'arrête SANS rien modifier.

FICHIERS = {'milieu.php': '<?php\nsession_start();\nrequire_once \'db.php\';\nrequire_once \'outils.php\';\n\n$id = (int) ($_GET[\'id\'] ?? 0);\n\n$stmt = mysqli_prepare($db, "SELECT id, nom, description, fait_cle FROM milieux WHERE id = ?");\nif (!$stmt) {\n    exit("La base de données doit être mise à jour : ouvre install.php une fois.");\n}\nmysqli_stmt_bind_param($stmt, "i", $id);\nmysqli_stmt_execute($stmt);\n$milieu = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));\nmysqli_stmt_close($stmt);\n\nif (!$milieu) {\n    http_response_code(404);\n    $titre = \'Milieu introuvable\';\n    require \'entete.php\';\n    echo \'<h1>Milieu introuvable</h1><p><a href="index.php">Retour à la liste des animaux</a></p>\';\n    require \'pied.php\';\n    exit;\n}\n\n// Les animaux qui vivent dans ce milieu\n$animaux = [];\n$stmt = mysqli_prepare($db, "SELECT a.id, a.nom, a.nom_scientifique\n        FROM animaux a\n        JOIN animal_milieu am ON am.animal_id = a.id\n        WHERE am.milieu_id = ?\n        ORDER BY a.nom");\nmysqli_stmt_bind_param($stmt, "i", $id);\nmysqli_stmt_execute($stmt);\n$res = mysqli_stmt_get_result($stmt);\nwhile ($ligne = mysqli_fetch_assoc($res)) {\n    $animaux[] = $ligne;\n}\nmysqli_stmt_close($stmt);\n\n// Les autres milieux\n$autres = [];\n$stmt = mysqli_prepare($db, "SELECT id, nom FROM milieux WHERE id <> ? ORDER BY nom");\nmysqli_stmt_bind_param($stmt, "i", $id);\nmysqli_stmt_execute($stmt);\n$res = mysqli_stmt_get_result($stmt);\nwhile ($ligne = mysqli_fetch_assoc($res)) {\n    $autres[] = $ligne;\n}\nmysqli_stmt_close($stmt);\n\n$couleur = couleur_milieu($milieu[\'nom\']);\n$paragraphes = [];\nif (!empty($milieu[\'description\'])) {\n    foreach (preg_split(\'/\\R{2,}/\', trim($milieu[\'description\'])) as $p) {\n        if (trim($p) !== \'\') {\n            $paragraphes[] = trim($p);\n        }\n    }\n}\n\n$titre = $milieu[\'nom\'] . \' - Faune de Guyane\';\n$pleine_largeur = true;\nrequire \'entete.php\';\n?>\n<header class="fiche-hero" style="--c: <?= htmlspecialchars($couleur) ?>">\n    <div class="container">\n        <nav class="fil" aria-label="Fil d\'Ariane">\n            <a href="index.php">Accueil</a>\n            <span aria-hidden="true">/</span>\n            <a href="index.php?milieu=<?= (int) $milieu[\'id\'] ?>">Animaux de ce milieu</a>\n            <span aria-hidden="true">/</span>\n            <span aria-current="page"><?= htmlspecialchars($milieu[\'nom\']) ?></span>\n        </nav>\n        <h1><?= htmlspecialchars($milieu[\'nom\']) ?></h1>\n        <p class="page-chapo"><?= count($animaux) ?> <?= count($animaux) > 1 ? \'animaux\' : \'animal\' ?> de ce catalogue y vi<?= count($animaux) > 1 ? \'vent\' : \'t\' ?>.</p>\n    </div>\n</header>\n\n<main class="container milieu-corps" style="--c: <?= htmlspecialchars($couleur) ?>">\n    <?php if (count($paragraphes) === 0) { ?>\n        <p class="text-secondary">Ce milieu n\'a pas encore de présentation.</p>\n    <?php } else { ?>\n        <div class="milieu-texte">\n            <?php foreach ($paragraphes as $p) { ?>\n                <p><?= nl2br(htmlspecialchars($p)) ?></p>\n            <?php } ?>\n        </div>\n    <?php } ?>\n\n    <?php if (!empty($milieu[\'fait_cle\'])) { ?>\n        <aside class="fait-cle">\n            <h2>À retenir</h2>\n            <p><?= htmlspecialchars($milieu[\'fait_cle\']) ?></p>\n        </aside>\n    <?php } ?>\n</main>\n\n<section class="container voisins" style="--c: <?= htmlspecialchars($couleur) ?>">\n    <h2>Les animaux de ce milieu</h2>\n    <?php if (count($animaux) === 0) { ?>\n        <p class="text-secondary">Aucun animal n\'est encore associé à ce milieu.</p>\n    <?php } else { ?>\n        <div class="voisins-liste">\n            <?php foreach ($animaux as $a) { ?>\n                <a class="voisin" href="animal.php?id=<?= (int) $a[\'id\'] ?>">\n                    <strong><?= htmlspecialchars($a[\'nom\']) ?></strong>\n                    <?php if (!empty($a[\'nom_scientifique\'])) { ?>\n                        <em><?= htmlspecialchars($a[\'nom_scientifique\']) ?></em>\n                    <?php } ?>\n                </a>\n            <?php } ?>\n        </div>\n    <?php } ?>\n\n    <?php if (count($autres) > 0) { ?>\n        <h2 class="mt-5">Les autres milieux</h2>\n        <div class="d-flex flex-wrap gap-2">\n            <?php foreach ($autres as $o) { ?>\n                <a class="btn btn-outline-secondary" href="milieu.php?id=<?= (int) $o[\'id\'] ?>"><?= htmlspecialchars($o[\'nom\']) ?></a>\n            <?php } ?>\n        </div>\n    <?php } ?>\n</section>\n<?php require \'pied.php\'; ?>\n', 'vues/milieux_cartes.php': '<?php\n// Cartes de présentation des milieux sur l\'accueil. Variable fournie : $db\n$cartes_milieux = [];\n$res = mysqli_query($db, "SELECT m.id, m.nom, m.description, COUNT(am.animal_id) AS nb\n        FROM milieux m\n        LEFT JOIN animal_milieu am ON am.milieu_id = m.id\n        GROUP BY m.id, m.nom, m.description\n        ORDER BY m.nom");\nif ($res) {\n    while ($ligne = mysqli_fetch_assoc($res)) {\n        $cartes_milieux[] = $ligne;\n    }\n}\nif (count($cartes_milieux) > 0) { ?>\n    <section class="milieux-cartes" aria-label="Les milieux de Guyane">\n        <h2>Explorer les milieux</h2>\n        <div class="milieux-grille">\n            <?php foreach ($cartes_milieux as $m) { ?>\n                <a class="milieu-carte" style="--c: <?= htmlspecialchars(couleur_milieu($m[\'nom\'])) ?>" href="milieu.php?id=<?= (int) $m[\'id\'] ?>">\n                    <strong><?= htmlspecialchars($m[\'nom\']) ?></strong>\n                    <?php if (!empty($m[\'description\'])) { ?>\n                        <span><?= htmlspecialchars(extrait($m[\'description\'], 95)) ?></span>\n                    <?php } ?>\n                    <small><?= (int) $m[\'nb\'] ?> <?= (int) $m[\'nb\'] > 1 ? \'animaux\' : \'animal\' ?></small>\n                </a>\n            <?php } ?>\n        </div>\n    </section>\n<?php } ?>\n', 'admin/milieux_textes.php': '<?php\nrequire \'garde.php\';\nrequire_once \'../db.php\';\n\n$erreur = \'\';\n$ok = \'\';\n\nif ($_SERVER[\'REQUEST_METHOD\'] === \'POST\') {\n    $id = (int) ($_POST[\'id\'] ?? 0);\n    $description = isset($_POST[\'description\']) && is_string($_POST[\'description\']) ? trim($_POST[\'description\']) : \'\';\n    $fait = isset($_POST[\'fait_cle\']) && is_string($_POST[\'fait_cle\']) ? trim($_POST[\'fait_cle\']) : \'\';\n    if ($id <= 0) {\n        $erreur = "Milieu inconnu.";\n    } elseif (strlen($description) > 3000 || strlen($fait) > 255) {\n        $erreur = "Un des textes est trop long (3000 caractères pour la présentation, 255 pour « À retenir »).";\n    } else {\n        $stmt = mysqli_prepare($db, "UPDATE milieux SET description = NULLIF(?, \'\'), fait_cle = NULLIF(?, \'\') WHERE id = ?");\n        if ($stmt) {\n            mysqli_stmt_bind_param($stmt, "ssi", $description, $fait, $id);\n            $reussi = mysqli_stmt_execute($stmt);\n            mysqli_stmt_close($stmt);\n            $ok = $reussi ? "Texte enregistré." : \'\';\n            $erreur = $reussi ? \'\' : "L\'enregistrement a échoué.";\n        } else {\n            $erreur = "La base doit être mise à jour : ouvre install.php une fois.";\n        }\n    }\n}\n\n$lignes = [];\n$res = mysqli_query($db, "SELECT id, nom, description, fait_cle FROM milieux ORDER BY nom");\nif ($res) {\n    while ($l = mysqli_fetch_assoc($res)) {\n        $lignes[] = $l;\n    }\n}\n\n$base = \'../\';\n$titre = \'Textes des milieux\';\nrequire \'../entete.php\';\nrequire \'menu.php\';\n?>\n<h1 class="mb-1">Textes des milieux</h1>\n<p class="text-secondary mb-4">Ce texte s\'affiche sur la page de chaque milieu. Sépare les paragraphes par une ligne vide.</p>\n\n<?php if ($ok !== \'\') { ?>\n    <div class="alert alert-success py-2" role="status"><?= htmlspecialchars($ok) ?></div>\n<?php } ?>\n<?php if ($erreur !== \'\') { ?>\n    <div class="alert alert-danger py-2"><?= htmlspecialchars($erreur) ?></div>\n<?php } ?>\n\n<?php foreach ($lignes as $l) { ?>\n    <form method="post" class="vstack gap-2 mb-5">\n        <input type="hidden" name="id" value="<?= (int) $l[\'id\'] ?>">\n        <h2 class="h5 mb-0"><?= htmlspecialchars($l[\'nom\']) ?></h2>\n        <div>\n            <label for="d<?= (int) $l[\'id\'] ?>" class="form-label">Présentation</label>\n            <textarea class="form-control" id="d<?= (int) $l[\'id\'] ?>" name="description" rows="6" maxlength="3000"><?= htmlspecialchars($l[\'description\'] ?? \'\') ?></textarea>\n        </div>\n        <div>\n            <label for="f<?= (int) $l[\'id\'] ?>" class="form-label">À retenir (une phrase)</label>\n            <input type="text" class="form-control" id="f<?= (int) $l[\'id\'] ?>" name="fait_cle" maxlength="255" value="<?= htmlspecialchars($l[\'fait_cle\'] ?? \'\') ?>">\n        </div>\n        <div><button type="submit" class="btn btn-primary">Enregistrer</button> <a class="btn btn-link" href="../milieu.php?id=<?= (int) $l[\'id\'] ?>">Voir la page</a></div>\n    </form>\n<?php } ?>\n<?php require \'../pied.php\'; ?>\n', 'donnees_milieux.sql': "-- Textes de présentation des milieux (à importer après install.php).\n-- Ils ne remplacent jamais un texte déjà rédigé : seuls les champs vides sont remplis.\n-- mysql --default-character-set=utf8mb4 -u faune -pfaune_mdp faune < donnees_milieux.sql\n\nINSERT IGNORE INTO milieux (nom) VALUES ('Littoral');\n\nUPDATE milieux SET\n    description = 'La forêt amazonienne recouvre environ 96 % de la Guyane, soit plus de 8 millions d''hectares. C''est un milieu en étages : la canopée, haute et touffue, où vivent singes, oiseaux et paresseux ; le sous-bois sombre et humide, que parcourent tapirs et félins ; et le sol couvert de feuilles, où s''activent insectes et fourmis.\n\nLes pluies y sont très abondantes, et les cours d''eau qui la traversent servent de routes aux animaux comme aux habitants. Une grande partie de la forêt reste difficile d''accès, ce qui explique qu''elle conserve encore beaucoup de mystères.',\n    fait_cle = 'La forêt couvre environ 96 % du territoire guyanais.'\nWHERE nom = 'Forêt' AND description IS NULL;\n\nUPDATE milieux SET\n    description = 'La mangrove est une forêt qui pousse les pieds dans l''eau salée, le long de la côte, là où la marée monte et descend. En Guyane, elle ne compte que quelques espèces d''arbres, dont les palétuviers Avicennia au bord de la mer.\n\nLeurs racines retiennent la vase et abritent crabes, poissons et crevettes, ce qui attire des oiseaux comme l''ibis rouge. La mangrove n''est pas figée : la vase apportée par l''Amazone se déplace le long de la côte en bancs. La mangrove s''installe sur les nouveaux bancs, puis recule quand ils s''érodent.',\n    fait_cle = 'La côte guyanaise fait partie de la plus longue côte vaseuse du monde, entre l''Amazone et l''Orénoque (environ 1 200 km).'\nWHERE nom = 'Mangrove' AND description IS NULL;\n\nUPDATE milieux SET\n    description = 'Les cours d''eau de Guyane coulent du sud vers le nord jusqu''à l''océan Atlantique. Le Maroni, à l''ouest, mesure environ 520 km et sert de frontière avec le Suriname ; l''Oyapock marque la frontière avec le Brésil, à l''est.\n\nLes fleuves sont entrecoupés de rapides, appelés sauts, et bordés de forêt. Ils sont indispensables aux caïmans, aux loutres, aux poissons et aux oiseaux pêcheurs, et ils donnent accès à l''intérieur du pays.',\n    fait_cle = 'Le Maroni mesure environ 520 km et sépare la Guyane du Suriname.'\nWHERE nom = 'Rivière' AND description IS NULL;\n\nUPDATE milieux SET\n    description = 'Les savanes sont des plaines d''herbes de la plaine côtière, surtout entre Cayenne et Organabo. Elles sont parsemées d''îlots de forêt et de palmiers bâches le long des criques, et passent de zones sèches à des zones inondées selon la saison.\n\nCe milieu ouvert accueille des rapaces, des oiseaux de marais et de nombreux insectes. Il est fragile : il se trouve sur la zone la plus peuplée de Guyane.',\n    fait_cle = 'Les savanes littorales forment une bande d''environ 150 km de long et couvrent environ 75 000 hectares.'\nWHERE nom = 'Savane' AND description IS NULL;\n\nUPDATE milieux SET\n    description = 'Le littoral est la bande de terre au contact de l''océan Atlantique : plages de sable, vasières et estuaires. C''est aussi là que vit la majorité des habitants de la Guyane.\n\nDes tortues marines, dont la tortue luth, viennent y pondre. À marée basse, les vasières nourrissent de nombreux oiseaux de rivage. La côte change sans cesse, car les bancs de vase venus de l''Amazone la remodèlent.',\n    fait_cle = 'La côte guyanaise est remodelée en permanence par les bancs de vase de l''Amazone.'\nWHERE nom = 'Littoral' AND description IS NULL;\n"}
INSTALL_MILIEUX = '// ---- Présentation des milieux (page de chaque milieu) ----\nforeach ([\'description\' => \'TEXT NULL\', \'fait_cle\' => \'VARCHAR(255) NULL\'] as $colonne_milieu => $definition_milieu) {\n    $colonnes_milieu = mysqli_query($db, "SHOW COLUMNS FROM milieux LIKE \'" . $colonne_milieu . "\'");\n    if ($colonnes_milieu && mysqli_num_rows($colonnes_milieu) === 0) {\n        mysqli_query($db, "ALTER TABLE milieux ADD " . $colonne_milieu . " " . $definition_milieu);\n    }\n}\necho "Présentation des milieux : OK\\n";\n'
MILIEUX_CSS = '\n\n/* Présentation des milieux */\n.milieu-corps { padding-top: 2.5rem; padding-bottom: 2rem; display: grid; grid-template-columns: minmax(0, 1fr) 20rem; gap: 2.5rem; align-items: start; }\n.milieu-texte p { font-size: 1.2rem; line-height: 1.8; max-width: 62ch; margin: 0 0 1.2rem; }\n.fait-cle { padding: 1.3rem 1.4rem; border-radius: 1rem; background: color-mix(in srgb, var(--c) 12%, var(--bs-tertiary-bg, #fff)); border: 1px solid color-mix(in srgb, var(--c) 35%, transparent); border-left: 5px solid var(--c); }\n.fait-cle h2 { font-size: 1rem; margin: 0 0 .5rem; }\n.fait-cle p { margin: 0; font-weight: 600; line-height: 1.5; }\n.milieu-lien { margin: 0 0 1rem; }\n\n.milieux-cartes { margin-bottom: 2.5rem; }\n.milieux-cartes h2 { font-size: 1.4rem; margin-bottom: 1rem; }\n.milieux-grille { display: grid; grid-template-columns: repeat(auto-fill, minmax(15rem, 1fr)); gap: 1rem; }\n.milieu-carte { display: flex; flex-direction: column; gap: .4rem; padding: 1.1rem 1.2rem; border-radius: 1rem; color: inherit; text-decoration: none;\n    background: linear-gradient(160deg, color-mix(in srgb, var(--c) 22%, var(--bs-tertiary-bg, #fff)), var(--bs-tertiary-bg, #fff) 70%);\n    border: 1px solid var(--bs-border-color); border-top: 4px solid var(--c); transition: transform .15s, box-shadow .15s; }\n.milieu-carte:hover { transform: translateY(-3px); box-shadow: 0 .6rem 1.2rem rgba(0, 0, 0, .15); }\n.milieu-carte strong { font-size: 1.15rem; }\n.milieu-carte span { font-size: .92rem; line-height: 1.45; color: var(--bs-secondary-color); }\n.milieu-carte small { margin-top: auto; font-weight: 600; color: var(--c); }\n\n@media (max-width: 900px) {\n    .milieu-corps { grid-template-columns: 1fr; }\n}\n@media (prefers-reduced-motion: reduce) {\n    .milieu-carte { transition: none; }\n    .milieu-carte:hover { transform: none; }\n}\n'
README_MILIEUX = "\n## Pages des milieux\n\nChaque milieu (forêt, mangrove, rivière, savane, littoral) a sa page `milieu.php?id=...` avec une présentation et la liste de ses animaux. Après `php install.php`, on peut charger les textes d'exemple :\n\n```\nmysql --default-character-set=utf8mb4 -u faune -p faune < donnees_milieux.sql\n```\n\nL'administrateur modifie ces textes dans `admin/milieux_textes.php`.\n"

import os, re, subprocess, sys

erreurs = []
sorties = {}

def lire(chemin):
    if chemin in sorties:
        return sorties[chemin]
    if not os.path.isfile(chemin):
        erreurs.append(chemin + " : fichier introuvable (lance ce script depuis la racine du projet).")
        return None
    with open(chemin, encoding='utf-8') as f:
        return f.read()

def remplacer(chemin, ancre, nouveau):
    c = lire(chemin)
    if c is None:
        return
    n = c.count(ancre)
    if n != 1:
        erreurs.append("%s : point d'ancrage trouvé %d fois (attendu : 1) : %s" % (chemin, n, ancre.strip().split('\n')[0][:70]))
        return
    sorties[chemin] = c.replace(ancre, nouveau)

# 1. Nouveaux fichiers
for chemin, contenu in FICHIERS.items():
    sorties[chemin] = contenu

# 2. outils.php doit connaître extrait() (ajoutée par boost_vie.py)
c = lire('outils.php')
if c is not None and 'function extrait' not in c:
    erreurs.append("outils.php : la fonction extrait() manque. Lance d'abord python3 boost_vie.py.")

# 3. install.php : colonnes description et fait_cle sur milieux
c = lire('install.php')
if c is not None and 'ALTER TABLE milieux ADD' not in c:
    lignes = c.split('\n')
    pos = [i for i, l in enumerate(lignes) if 'Installation terminée' in l]
    if len(pos) != 1:
        erreurs.append("install.php : je n'ai pas trouvé exactement une ligne « Installation terminée ».")
    else:
        lignes.insert(pos[0], INSTALL_MILIEUX.rstrip('\n'))
        sorties['install.php'] = '\n'.join(lignes)

# 4. vues/accueil.php : cartes des milieux et lien « en savoir plus »
CONDITION = '$filtre === 0 && $q === \'\' && empty($categorie_choisie) && empty($carac_choisie)'
c = lire('vues/accueil.php')
if c is not None and 'milieux_cartes.php' not in c:
    ligne_du_jour = '<?php if (' + CONDITION + ') { require "vues/du_jour.php"; } ?>'
    remplacer('vues/accueil.php', ligne_du_jour,
              ligne_du_jour + '\n    <?php if (' + CONDITION + ') { require "vues/milieux_cartes.php"; } ?>')
    remplacer('vues/accueil.php', '<form class="recherche" method="get" action="index.php" role="search">',
              '<?php if ($filtre > 0) { ?>\n    <p class="milieu-lien"><a href="milieu.php?id=<?= (int) $filtre ?>">En savoir plus sur ce milieu</a></p>\n    <?php } ?>\n    <form class="recherche" method="get" action="index.php" role="search">')

# 5. admin/menu.php : lien vers les textes
c = lire('admin/menu.php')
if c is not None and 'milieux_textes.php' not in c:
    lignes = c.split('\n')
    pos = [i for i, l in enumerate(lignes) if 'milieux.php' in l]
    if len(pos) != 1:
        erreurs.append("admin/menu.php : je n'ai pas trouvé exactement une ligne avec milieux.php.")
    else:
        lignes.insert(pos[0] + 1, lignes[pos[0]].replace('milieux', 'milieux_textes').replace('Milieux', 'Textes des milieux'))
        sorties['admin/menu.php'] = '\n'.join(lignes)

# 6. CSS et README
c = lire('assets/css/style.css')
if c is not None and 'Présentation des milieux' not in c:
    sorties['assets/css/style.css'] = c.rstrip('\n') + '\n' + MILIEUX_CSS
if os.path.isfile('README.md'):
    c = lire('README.md')
    if 'Pages des milieux' not in c:
        sorties['README.md'] = c.rstrip('\n') + '\n' + README_MILIEUX

if erreurs:
    print("RIEN N'A ÉTÉ MODIFIÉ. Problèmes rencontrés :")
    for e in erreurs:
        print("  - " + e)
    print("\nEnvoie-moi ce message.")
    sys.exit(1)

modifies = []
for chemin, contenu in sorties.items():
    if os.path.isfile(chemin):
        with open(chemin, encoding='utf-8') as f:
            if f.read() == contenu:
                continue
    dossier = os.path.dirname(chemin)
    if dossier:
        os.makedirs(dossier, exist_ok=True)
    with open(chemin, 'w', encoding='utf-8') as f:
        f.write(contenu)
    modifies.append(chemin)

print("Fichiers écrits ou modifiés : %d" % len(modifies))
for m in modifies:
    print("  " + m)
if not modifies:
    print("  (rien à faire : tout était déjà en place)")
for chemin in modifies:
    if chemin.endswith('.php'):
        try:
            r = subprocess.run(['php', '-l', chemin], capture_output=True, text=True)
            if r.returncode != 0:
                print("ERREUR DE SYNTAXE dans " + chemin + " :\n" + r.stdout + r.stderr)
        except FileNotFoundError:
            print("(php introuvable : syntaxe non vérifiée)")
            break
print("\nÉtapes suivantes :")
print("  php install.php")
print("  mysql --default-character-set=utf8mb4 -u faune -p faune < donnees_milieux.sql")
