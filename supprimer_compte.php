<?php
session_start();
require_once 'db.php';

// Réservé aux utilisateurs connectés, et uniquement en POST
if (!isset($_SESSION['id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$stmt = mysqli_prepare($db, "DELETE FROM utilisateurs WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $_SESSION['id']);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

$_SESSION = [];
session_destroy();
header('Location: index.php');
exit;
