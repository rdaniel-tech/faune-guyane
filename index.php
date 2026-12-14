<?php
session_start();
require_once 'db.php';
require_once 'outils.php';

// Milieu choisi dans le filtre (0 = tous) et texte recherché
$filtre = (int) ($_GET['milieu'] ?? 0);
$q = trim($_GET['q'] ?? '');
if (strlen($q) > 60) {
    $q = substr($q, 0, 60);
}

// Les milieux, avec le nombre d'animaux de chacun
$milieux = [];
$res = mysqli_query($db, "SELECT m.id, m.nom, COUNT(am.animal_id) AS nb
        FROM milieux m
        LEFT JOIN animal_milieu am ON am.milieu_id = m.id
        GROUP BY m.id
        ORDER BY m.nom");
while ($ligne = mysqli_fetch_assoc($res)) {
    $milieux[] = $ligne;
}

$res = mysqli_query($db, "SELECT COUNT(*) AS total FROM animaux");
$total = (int) mysqli_fetch_assoc($res)['total'];

// Les animaux, avec la liste de leurs milieux (jointure sur la table many-to-many)
$conditions = [];
$types = '';
$valeurs = [];
if ($filtre > 0) {
    $conditions[] = "a.id IN (SELECT animal_id FROM animal_milieu WHERE milieu_id = ?)";
    $types .= 'i';
    $valeurs[] = $filtre;
}
if ($q !== '') {
    $conditions[] = "(a.nom LIKE ? OR a.description LIKE ?)";
    $types .= 'ss';
    $motif = '%' . addcslashes($q, '%_\\') . '%';
    $valeurs[] = $motif;
    $valeurs[] = $motif;
}

$sql = "SELECT a.id, a.nom, a.description,
               GROUP_CONCAT(m.nom ORDER BY m.nom SEPARATOR '||') AS milieux
        FROM animaux a
        LEFT JOIN animal_milieu am ON am.animal_id = a.id
        LEFT JOIN milieux m ON m.id = am.milieu_id";
if (count($conditions) > 0) {
    $sql .= " WHERE " . implode(' AND ', $conditions);
}
$sql .= " GROUP BY a.id ORDER BY a.nom";

$stmt = mysqli_prepare($db, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$valeurs);
}
mysqli_stmt_execute($stmt);
$resultat = mysqli_stmt_get_result($stmt);
$animaux = [];
while ($ligne = mysqli_fetch_assoc($resultat)) {
    $animaux[] = $ligne;
}
mysqli_stmt_close($stmt);

$favoris = isset($_SESSION["id"]) ? ids_favoris($db, (int) $_SESSION["id"]) : [];
$titre = 'Faune de Guyane';
$pleine_largeur = true;
require 'entete.php';
require 'vues/accueil.php';
require 'pied.php';
