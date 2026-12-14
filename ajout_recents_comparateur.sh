#!/bin/bash
# À lancer depuis la racine du projet : bash ajout_recents_comparateur.sh
# Ajoute : animaux récemment consultés (cookie) + comparateur d'animaux.
# Peut être relancé sans danger (il ne duplique rien).
set -e
for f in outils.php animal.php entete.php vues/accueil.php assets/css/style.css; do
    [ -f "$f" ] || { echo "ERREUR : $f introuvable. Lance ce script depuis la racine du projet (faune-guyane)."; exit 1; }
done

# ---------- 1. Nouveaux fichiers ----------
cat > comparateur.php <<'PHP'
<?php
session_start();
require_once 'db.php';
require_once 'outils.php';

$max = 3;

// La sélection est gardée en session. On ne fait jamais confiance à son contenu.
$selection = [];
if (isset($_SESSION['comparaison']) && is_array($_SESSION['comparaison'])) {
    foreach ($_SESSION['comparaison'] as $valeur) {
        $n = (int) $valeur;
        if ($n > 0 && !in_array($n, $selection, true)) {
            $selection[] = $n;
        }
    }
}
$selection = array_slice($selection, 0, $max);

// Actions (ajouter, retirer, vider), puis redirection pour éviter le renvoi du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $message = '';

    if ($action === 'ajouter' && $id > 0) {
        if (in_array($id, $selection, true)) {
            $message = 'Cet animal est déjà dans le comparateur.';
        } elseif (count($selection) >= $max) {
            $message = 'Le comparateur est plein : retire un animal pour en ajouter un autre.';
        } else {
            $stmt = mysqli_prepare($db, "SELECT id FROM animaux WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            $existe = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if ($existe) {
                $selection[] = $id;
            }
        }
    } elseif ($action === 'retirer') {
        $selection = array_values(array_diff($selection, [$id]));
    } elseif ($action === 'vider') {
        $selection = [];
    }

    $_SESSION['comparaison'] = $selection;
    $_SESSION['message_comparaison'] = $message;
    header('Location: comparateur.php');
    exit;
}

$message = $_SESSION['message_comparaison'] ?? '';
unset($_SESSION['message_comparaison']);

// Chargement des animaux choisis (dans l'ordre de la sélection)
$animaux = [];
foreach ($selection as $id) {
    $stmt = mysqli_prepare($db, "SELECT a.id, a.nom, a.nom_scientifique, a.taille, a.regime, a.statut,
            GROUP_CONCAT(m.nom ORDER BY m.nom SEPARATOR '||') AS milieux
            FROM animaux a
            LEFT JOIN animal_milieu am ON am.animal_id = a.id
            LEFT JOIN milieux m ON m.id = am.milieu_id
            WHERE a.id = ?
            GROUP BY a.id");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $ligne = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if ($ligne) {
        $animaux[] = $ligne;
    }
}
// On retire de la session les animaux qui n'existent plus
$ids_choisis = array_map(function ($a) { return (int) $a['id']; }, $animaux);
$_SESSION['comparaison'] = $ids_choisis;

// Animaux que l'on peut encore ajouter
$autres = [];
if (count($animaux) < $max) {
    $res = mysqli_query($db, "SELECT id, nom FROM animaux ORDER BY nom");
    while ($ligne = mysqli_fetch_assoc($res)) {
        if (!in_array((int) $ligne['id'], $ids_choisis, true)) {
            $autres[] = $ligne;
        }
    }
}

$vide = '<span class="text-body-secondary">—</span>';
$titre = 'Comparateur - Faune de Guyane';
require 'entete.php';
?>
<h1 class="mb-1">Comparateur</h1>
<p class="text-body-secondary">Compare jusqu'à <?= (int) $max ?> animaux côte à côte.</p>

<?php if ($message !== '') { ?>
    <div class="alert alert-warning" role="alert"><?= htmlspecialchars($message) ?></div>
<?php } ?>

<?php if (count($autres) > 0) { ?>
    <form method="post" action="comparateur.php" class="row g-2 align-items-end mb-4">
        <input type="hidden" name="action" value="ajouter">
        <div class="col-sm-8 col-md-6">
            <label for="id" class="form-label">Ajouter un animal</label>
            <select class="form-select" id="id" name="id" required>
                <option value="">Choisir un animal</option>
                <?php foreach ($autres as $o) { ?>
                    <option value="<?= (int) $o['id'] ?>"><?= htmlspecialchars($o['nom']) ?></option>
                <?php } ?>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-success">Ajouter</button>
        </div>
    </form>
<?php } ?>

<?php if (count($animaux) === 0) { ?>
    <div class="vide">
        <p class="h5 mb-2">Aucun animal à comparer pour le moment.</p>
        <p class="mb-0">Choisis un animal dans la liste ci-dessus, ou utilise le bouton « Comparer » sur la fiche d'un animal.</p>
    </div>
<?php } else { ?>
    <?php if (count($animaux) === 1) { ?>
        <p class="text-body-secondary">Ajoute un deuxième animal pour comparer.</p>
    <?php } ?>
    <div class="table-responsive">
        <table class="table align-middle comparateur">
            <thead>
                <tr>
                    <th scope="col"></th>
                    <?php foreach ($animaux as $a) { ?>
                        <th scope="col">
                            <a class="h5 d-block mb-2" href="animal.php?id=<?= (int) $a['id'] ?>"><?= htmlspecialchars($a['nom']) ?></a>
                            <form method="post" action="comparateur.php">
                                <input type="hidden" name="action" value="retirer">
                                <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                <button type="submit" class="btn btn-outline-secondary btn-sm">Retirer</button>
                            </form>
                        </th>
                    <?php } ?>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <th scope="row">Milieux</th>
                    <?php foreach ($animaux as $a) {
                        $liste = $a['milieux'] !== null && $a['milieux'] !== '' ? explode('||', $a['milieux']) : []; ?>
                        <td>
                            <?php foreach ($liste as $nom_milieu) { ?>
                                <span class="etiquette" style="--c: <?= htmlspecialchars(couleur_milieu($nom_milieu)) ?>"><?= htmlspecialchars($nom_milieu) ?></span>
                            <?php } ?>
                            <?php if (count($liste) === 0) { echo $vide; } ?>
                        </td>
                    <?php } ?>
                </tr>
                <tr>
                    <th scope="row">Nom scientifique</th>
                    <?php foreach ($animaux as $a) { ?>
                        <td><?= !empty($a['nom_scientifique']) ? '<em>' . htmlspecialchars($a['nom_scientifique']) . '</em>' : $vide ?></td>
                    <?php } ?>
                </tr>
                <tr>
                    <th scope="row">Taille</th>
                    <?php foreach ($animaux as $a) { ?>
                        <td><?= !empty($a['taille']) ? htmlspecialchars($a['taille']) : $vide ?></td>
                    <?php } ?>
                </tr>
                <tr>
                    <th scope="row">Régime</th>
                    <?php foreach ($animaux as $a) { ?>
                        <td><?= !empty($a['regime']) ? htmlspecialchars($a['regime']) : $vide ?></td>
                    <?php } ?>
                </tr>
                <tr>
                    <th scope="row">Conservation</th>
                    <?php foreach ($animaux as $a) { ?>
                        <td>
                            <?php if (!empty($a['statut'])) { ?>
                                <span class="statut" style="--c: <?= htmlspecialchars(couleur_statut($a['statut'])) ?>"><?= htmlspecialchars($a['statut']) ?></span>
                            <?php } else { echo $vide; } ?>
                        </td>
                    <?php } ?>
                </tr>
            </tbody>
        </table>
    </div>
    <form method="post" action="comparateur.php">
        <input type="hidden" name="action" value="vider">
        <button type="submit" class="btn btn-link p-0">Tout retirer</button>
    </form>
<?php } ?>
<?php require 'pied.php'; ?>
PHP

cat > effacer_recents.php <<'PHP'
<?php
// Supprime le cookie des animaux récemment consultés (formulaire POST uniquement)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    setcookie('recents', '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    unset($_COOKIE['recents']);
}
header('Location: index.php');
exit;
PHP

cat > vues/recents.php <<'PHP'
<?php
// Bandeau « Récemment consultés ». Variable fournie : $db (connexion)
$recents = animaux_recents($db);
if (count($recents) > 0) { ?>
    <section class="recents" aria-label="Animaux récemment consultés">
        <div class="recents-tete">
            <h2>Récemment consultés</h2>
            <form method="post" action="effacer_recents.php">
                <button type="submit" class="lien-discret">Effacer l'historique</button>
            </form>
        </div>
        <div class="recents-liste">
            <?php foreach ($recents as $r) { ?>
                <a class="recent" style="--c: <?= htmlspecialchars($r['milieu'] !== null ? couleur_milieu($r['milieu']) : '#7C8A82') ?>"
                   href="animal.php?id=<?= (int) $r['id'] ?>"><?= htmlspecialchars($r['nom']) ?></a>
            <?php } ?>
        </div>
    </section>
<?php } ?>
PHP

# ---------- 2. Modifications des fichiers existants ----------
python3 - <<'PY'
import re, sys

def lire(p):
    with open(p, encoding='utf-8') as f:
        return f.read()

def ecrire(p, s):
    with open(p, 'w', encoding='utf-8') as f:
        f.write(s)

def echec(msg):
    print("ERREUR : " + msg)
    sys.exit(1)

# --- outils.php : fonctions ---
s = lire('outils.php')
if 'function ids_recents' not in s:
    s = re.sub(r'\s*\?>\s*$', '\n', s)
    s = s.rstrip('\n') + '''

// ---- Animaux récemment consultés (cookie « recents » : identifiants séparés par des virgules) ----

// Lit le cookie et ne garde que des identifiants valides (jamais confiance au cookie)
function ids_recents() {
    $brut = $_COOKIE['recents'] ?? '';
    if (!is_string($brut)) {
        return [];
    }
    $ids = [];
    foreach (explode(',', $brut) as $morceau) {
        if (ctype_digit($morceau) && (int) $morceau > 0 && !in_array((int) $morceau, $ids, true)) {
            $ids[] = (int) $morceau;
        }
    }
    return array_slice($ids, 0, 5);
}

// Met l'animal en tête de la liste et réécrit le cookie (30 jours). À appeler avant tout affichage.
function memoriser_recent($id) {
    $ids = array_values(array_diff(ids_recents(), [$id]));
    array_unshift($ids, $id);
    $valeur = implode(',', array_slice($ids, 0, 5));
    setcookie('recents', $valeur, [
        'expires'  => time() + 30 * 24 * 3600,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE['recents'] = $valeur;
}

// Les animaux du cookie (id, nom, premier milieu), dans l'ordre du plus récent au plus ancien
function animaux_recents($db) {
    $ids = ids_recents();
    if (count($ids) === 0) {
        return [];
    }
    $marques = implode(',', array_fill(0, count($ids), '?'));
    $stmt = mysqli_prepare($db, "SELECT a.id, a.nom,
            (SELECT m.nom FROM animal_milieu am JOIN milieux m ON m.id = am.milieu_id
              WHERE am.animal_id = a.id ORDER BY m.nom LIMIT 1) AS milieu
            FROM animaux a WHERE a.id IN ($marques)");
    mysqli_stmt_bind_param($stmt, str_repeat('i', count($ids)), ...$ids);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $par_id = [];
    while ($ligne = mysqli_fetch_assoc($res)) {
        $par_id[(int) $ligne['id']] = $ligne;
    }
    mysqli_stmt_close($stmt);
    $resultat = [];
    foreach ($ids as $id) {
        if (isset($par_id[$id])) {
            $resultat[] = $par_id[$id];
        }
    }
    return $resultat;
}

// Couleur du badge de statut de conservation
function couleur_statut($statut) {
    $couleurs = [
        'Préoccupation mineure' => '#3C9A5F',
        'Quasi menacé'          => '#8FA31E',
        'Vulnérable'            => '#D9A400',
        'En danger'             => '#E0701B',
        'En danger critique'    => '#C62828',
    ];
    return $couleurs[$statut] ?? '#7C8A82';
}
'''
    ecrire('outils.php', s)
    print("outils.php : fonctions ajoutées")
else:
    print("outils.php : déjà à jour")

# --- animal.php : mémoriser la visite + bouton Comparer ---
s = lire('animal.php')
if 'memoriser_recent(' not in s:
    ancre = "$titre = $animal['nom'] . ' - Faune de Guyane';"
    if s.count(ancre) != 1:
        echec("animal.php : la ligne du titre n'a pas été trouvée (animal.php différent de ce que j'attendais). Envoie-moi 'grep -n titre animal.php'.")
    s = s.replace(ancre, "memoriser_recent((int) $animal['id']);\n" + ancre)
if 'name="action" value="ajouter"' not in s:
    ancre = '<p class="description">'
    if s.count(ancre) != 1:
        echec("animal.php : la ligne <p class=\"description\"> n'a pas été trouvée. Envoie-moi 'grep -n description animal.php'.")
    bouton = ('<form method="post" action="comparateur.php" class="mb-3">\n'
              '        <input type="hidden" name="action" value="ajouter">\n'
              '        <input type="hidden" name="id" value="<?= (int) $animal[\'id\'] ?>">\n'
              '        <button type="submit" class="btn btn-outline-secondary btn-sm">Comparer avec un autre animal</button>\n'
              '    </form>\n\n    ')
    s = s.replace(ancre, bouton + ancre)
ecrire('animal.php', s)
print("animal.php : OK")

# --- vues/accueil.php : bandeau récents ---
s = lire('vues/accueil.php')
if 'vues/recents.php' not in s:
    ancre = '<main class="container py-5">'
    if s.count(ancre) != 1:
        echec("vues/accueil.php : la balise <main class=\"container py-5\"> n'a pas été trouvée.")
    s = s.replace(ancre, ancre + '\n    <?php if ($filtre === 0 && $q === \'\') { require "vues/recents.php"; } ?>')
    ecrire('vues/accueil.php', s)
print("vues/accueil.php : OK")

# --- entete.php : lien Comparateur (copie de la ligne du Quiz) ---
s = lire('entete.php')
if 'comparateur.php' not in s:
    lignes = s.split('\n')
    pos = [i for i, l in enumerate(lignes) if 'quiz.php' in l]
    if len(pos) != 1:
        echec("entete.php : je n'ai pas trouvé exactement une ligne contenant quiz.php. Envoie-moi 'grep -n quiz entete.php'.")
    modele = lignes[pos[0]]
    if '>Quiz<' not in modele or '</li>' not in modele:
        echec("entete.php : la ligne du Quiz a une forme inattendue. Envoie-moi 'grep -n quiz entete.php'.")
    nouvelle = modele.replace('quiz.php', 'comparateur.php')
    nouvelle = nouvelle.replace("'quiz'", "'comparateur'").replace('"quiz"', '"comparateur"')
    badge = ('Comparateur<?php if (!empty($_SESSION["comparaison"]) && is_array($_SESSION["comparaison"])) { ?> '
             '<span class="badge text-bg-secondary"><?= count($_SESSION["comparaison"]) ?></span><?php } ?>')
    nouvelle = nouvelle.replace('>Quiz<', '>' + badge + '<')
    lignes.insert(pos[0] + 1, nouvelle)
    ecrire('entete.php', '\n'.join(lignes))
print("entete.php : OK")

# --- CSS ---
s = lire('assets/css/style.css')
if '.recents' not in s:
    s = s.rstrip('\n') + '''

/* Récemment consultés */
.recents { margin-bottom: 2rem; padding: 1rem 1.25rem; border: 1px solid var(--bs-border-color); border-radius: .9rem; background: var(--bs-tertiary-bg); }
.recents-tete { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: .75rem; }
.recents h2 { font-size: 1.05rem; margin: 0; }
.recents-liste { display: flex; flex-wrap: wrap; gap: .5rem; }
.recent { display: inline-flex; align-items: center; gap: .5rem; padding: .35rem .85rem; border-radius: 999px; border: 1px solid var(--bs-border-color); background: var(--bs-body-bg); color: inherit; text-decoration: none; }
.recent::before { content: ""; width: .6rem; height: .6rem; border-radius: 50%; background: var(--c, #7C8A82); }
.recent:hover { border-color: var(--c, #7C8A82); }
.lien-discret { background: none; border: 0; padding: 0; color: var(--bs-secondary-color); text-decoration: underline; cursor: pointer; font-size: .9rem; }

/* Comparateur */
.comparateur th[scope="row"] { white-space: nowrap; font-weight: 600; width: 10rem; }
.comparateur thead th, .comparateur td { min-width: 11rem; }
'''
    ecrire('assets/css/style.css', s)
print("style.css : OK")
PY

# ---------- 3. Vérification de la syntaxe ----------
for f in comparateur.php effacer_recents.php vues/recents.php outils.php animal.php vues/accueil.php entete.php; do
    php -l "$f" | grep -v "^No syntax errors" || true
done
echo
echo "Terminé. Lance le site : php -S localhost:8000"
