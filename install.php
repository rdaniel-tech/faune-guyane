<?php
// Installation : crée la base (si possible), les tables, les milieux et le compte admin.
// Peut être relancé sans danger : rien n'est écrasé, les colonnes manquantes sont ajoutées.
header('Content-Type: text/plain; charset=utf-8');
require_once 'config.php';
mysqli_report(MYSQLI_REPORT_OFF);

$db = mysqli_connect(DB_HOST, DB_USER, DB_PASS);
if (!$db) {
    exit("Connexion impossible : " . mysqli_connect_error() . "\n");
}
mysqli_set_charset($db, 'utf8mb4');

// Le nom de la base vient de config.php : on vérifie qu'il est simple avant de l'utiliser
if (!preg_match('/^[A-Za-z0-9_]+$/', DB_NAME)) {
    exit("Nom de base invalide dans config.php.\n");
}

// Création de la base (peut échouer si l'utilisateur n'en a pas le droit : on teste ensuite)
mysqli_query($db, "CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4");
if (!mysqli_select_db($db, DB_NAME)) {
    exit("La base '" . DB_NAME . "' n'existe pas et n'a pas pu être créée. Crée-la avec un compte administrateur (voir README).\n");
}

$requetes = [
    "CREATE TABLE IF NOT EXISTS utilisateurs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        pseudo VARCHAR(50) NOT NULL UNIQUE,
        email VARCHAR(255) NOT NULL,
        mot_de_passe VARCHAR(255) NOT NULL,
        est_admin TINYINT(1) NOT NULL DEFAULT 0
    ) ENGINE=InnoDB",
    "CREATE TABLE IF NOT EXISTS animaux (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(100) NOT NULL,
        description TEXT
    ) ENGINE=InnoDB",
    "CREATE TABLE IF NOT EXISTS milieux (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(100) NOT NULL UNIQUE
    ) ENGINE=InnoDB",
    "CREATE TABLE IF NOT EXISTS animal_milieu (
        animal_id INT NOT NULL,
        milieu_id INT NOT NULL,
        PRIMARY KEY (animal_id, milieu_id),
        FOREIGN KEY (animal_id) REFERENCES animaux(id) ON DELETE CASCADE,
        FOREIGN KEY (milieu_id) REFERENCES milieux(id) ON DELETE CASCADE
    ) ENGINE=InnoDB",
    "CREATE TABLE IF NOT EXISTS favoris (
        utilisateur_id INT NOT NULL,
        animal_id INT NOT NULL,
        PRIMARY KEY (utilisateur_id, animal_id),
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
        FOREIGN KEY (animal_id) REFERENCES animaux(id) ON DELETE CASCADE
    ) ENGINE=InnoDB",
    "INSERT IGNORE INTO milieux (nom) VALUES ('Forêt'), ('Mangrove'), ('Rivière'), ('Savane')",
];

foreach ($requetes as $sql) {
    if (!mysqli_query($db, $sql)) {
        exit("Erreur SQL : " . mysqli_error($db) . "\n");
    }
}

// Fiche détaillée des animaux : colonnes ajoutées si elles n'existent pas encore
$colonnes = [
    'nom_scientifique' => 'VARCHAR(150) NULL',
    'taille'           => 'VARCHAR(100) NULL',
    'regime'           => 'VARCHAR(100) NULL',
    'statut'           => 'VARCHAR(40) NULL',
    'anecdote'         => 'TEXT NULL',
];
foreach ($colonnes as $nom_colonne => $definition) {
    $res = mysqli_query($db, "SHOW COLUMNS FROM animaux LIKE '$nom_colonne'");
    if ($res && mysqli_num_rows($res) === 0) {
        if (!mysqli_query($db, "ALTER TABLE animaux ADD COLUMN $nom_colonne $definition")) {
            exit("Erreur SQL : " . mysqli_error($db) . "\n");
        }
    }
}

// Compte administrateur : créé une seule fois, avec un mot de passe aléatoire affiché une fois
$mdp_admin = bin2hex(random_bytes(6));
$hash = password_hash($mdp_admin, PASSWORD_DEFAULT);
$stmt = mysqli_prepare($db, "INSERT IGNORE INTO utilisateurs (pseudo, email, mot_de_passe, est_admin) VALUES ('admin', 'admin@example.com', ?, 1)");
mysqli_stmt_bind_param($stmt, "s", $hash);
mysqli_stmt_execute($stmt);
if (mysqli_stmt_affected_rows($stmt) > 0) {
    echo "Compte admin créé. Identifiant : admin / mot de passe : $mdp_admin\n";
    echo "Note-le maintenant : il ne sera plus affiché.\n";
} else {
    echo "Le compte admin existe déjà.\n";
}
mysqli_stmt_close($stmt);

echo "Installation terminée.\n";
