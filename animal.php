<?php
session_start();
require_once 'db.php';
require_once 'outils.php';

// Animal au hasard : on choisit un animal et on redirige vers sa page
if (isset($_GET['hasard'])) {
    $res = mysqli_query($db, "SELECT id FROM animaux ORDER BY RAND() LIMIT 1");
    $ligne = mysqli_fetch_assoc($res);
    header('Location: ' . ($ligne ? 'animal.php?id=' . (int) $ligne['id'] : 'index.php'));
    exit;
}

// Animal précédent ou suivant dans l'ordre alphabétique (on boucle au début ou à la fin)
function voisin_alphabetique($db, $id, $nom, $suivant) {
    $sql = $suivant
        ? "SELECT id, nom FROM animaux WHERE nom > ? ORDER BY nom ASC LIMIT 1"
        : "SELECT id, nom FROM animaux WHERE nom < ? ORDER BY nom DESC LIMIT 1";
    $stmt = mysqli_prepare($db, $sql);
    mysqli_stmt_bind_param($stmt, "s", $nom);
    mysqli_stmt_execute($stmt);
    $ligne = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$ligne) {
        $res = mysqli_query($db, $suivant
            ? "SELECT id, nom FROM animaux ORDER BY nom ASC LIMIT 1"
            : "SELECT id, nom FROM animaux ORDER BY nom DESC LIMIT 1");
        $ligne = mysqli_fetch_assoc($res);
    }
    return ($ligne && (int) $ligne['id'] !== $id) ? $ligne : null;
}

$id = (int) ($_GET['id'] ?? 0);

$stmt = mysqli_prepare($db, "SELECT a.id, a.nom, a.description, a.nom_scientifique, a.taille, a.regime, a.statut, a.anecdote, a.categorie,
        (SELECT GROUP_CONCAT(c.nom ORDER BY c.nom SEPARATOR '||') FROM animal_caracteristique ac
          JOIN caracteristiques c ON c.id = ac.caracteristique_id WHERE ac.animal_id = a.id) AS caracs,
        GROUP_CONCAT(m.nom ORDER BY m.nom SEPARATOR '||') AS milieux,
        GROUP_CONCAT(m.id ORDER BY m.nom SEPARATOR '||') AS milieux_ids
        FROM animaux a
        LEFT JOIN animal_milieu am ON am.animal_id = a.id
        LEFT JOIN milieux m ON m.id = am.milieu_id
        WHERE a.id = ?
        GROUP BY a.id");
if (!$stmt) {
    exit("La base de données doit être mise à jour : ouvre install.php une fois.");
}
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$animal = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$animal) {
    http_response_code(404);
    $titre = 'Animal introuvable';
    require 'entete.php';
    echo '<h1>Animal introuvable</h1><p><a href="index.php">Retour à la liste des animaux</a></p>';
    require 'pied.php';
    exit;
}

$liste = $animal['milieux'] !== null && $animal['milieux'] !== '' ? explode('||', $animal['milieux']) : [];
$ids_milieux = $animal['milieux_ids'] !== null && $animal['milieux_ids'] !== '' ? explode('||', $animal['milieux_ids']) : [];
$couleur = count($liste) > 0 ? couleur_milieu($liste[0]) : '#7C8A82';
$caracs = $animal['caracs'] !== null && $animal['caracs'] !== '' ? explode('||', $animal['caracs']) : [];

// Quatre animaux qui vivent dans le même milieu
$voisins = [];
$stmt = mysqli_prepare($db, "SELECT a.id, a.nom, a.nom_scientifique
        FROM animaux a
        JOIN animal_milieu am ON am.animal_id = a.id
        WHERE am.milieu_id IN (SELECT milieu_id FROM animal_milieu WHERE animal_id = ?)
          AND a.id <> ?
        GROUP BY a.id
        ORDER BY RAND() LIMIT 4");
mysqli_stmt_bind_param($stmt, "ii", $id, $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($ligne = mysqli_fetch_assoc($res)) {
    $voisins[] = $ligne;
}
mysqli_stmt_close($stmt);

$precedent = voisin_alphabetique($db, $id, $animal['nom'], false);
$suivant = voisin_alphabetique($db, $id, $animal['nom'], true);

// Observations validées de cet animal (les trois dernières et le total)
$nb_obs = 0;
$obs_animal = [];
$stmt = mysqli_prepare($db, "SELECT COUNT(*) AS n FROM observations WHERE animal_id = ? AND statut = 'validee'");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $nb_obs = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['n'];
    mysqli_stmt_close($stmt);
}
$stmt = mysqli_prepare($db, "SELECT o.commune, o.date_observation, u.pseudo
        FROM observations o JOIN utilisateurs u ON u.id = o.utilisateur_id
        WHERE o.animal_id = ? AND o.statut = 'validee'
        ORDER BY o.date_observation DESC, o.id DESC LIMIT 3");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($ligne = mysqli_fetch_assoc($res)) {
        $obs_animal[] = $ligne;
    }
    mysqli_stmt_close($stmt);
}

$favoris = isset($_SESSION["id"]) ? ids_favoris($db, (int) $_SESSION["id"]) : [];

// Cookie des animaux récemment consultés (avant tout affichage)
memoriser_recent((int) $animal['id']);

$titre = $animal['nom'] . ' - Faune de Guyane';
$pleine_largeur = true;
require 'entete.php';
require 'vues/fiche.php';
require 'pied.php';
