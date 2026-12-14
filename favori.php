<?php
// Ajoute ou retire un animal des favoris de l'utilisateur connecté (formulaire POST uniquement)
session_start();
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}
if (!isset($_SESSION['id'])) {
    header('Location: connexion.php');
    exit;
}

$utilisateur = (int) $_SESSION['id'];
$animal = (int) ($_POST['animal_id'] ?? 0);
$action = $_POST['action'] ?? '';

if ($animal > 0 && $action === 'ajouter') {
    // On n'ajoute que si l'animal existe vraiment ; IGNORE évite le doublon
    $stmt = mysqli_prepare($db, "INSERT IGNORE INTO favoris (utilisateur_id, animal_id)
            SELECT ?, id FROM animaux WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $utilisateur, $animal);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
} elseif ($animal > 0 && $action === 'retirer') {
    $stmt = mysqli_prepare($db, "DELETE FROM favoris WHERE utilisateur_id = ? AND animal_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $utilisateur, $animal);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

// Retour sur la page d'où vient le clic, seulement si c'est une page du site
$retour = $_POST['retour'] ?? 'index.php';
if (!preg_match('/^[a-z_]+\.php(\?[A-Za-z0-9=&_%.-]*)?$/', $retour)) {
    $retour = 'index.php';
}
header('Location: ' . $retour);
exit;
