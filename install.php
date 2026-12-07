<?php
require_once 'config.php';

// On gère les erreurs nous-mêmes (mysqli en mode procédural)
mysqli_report(MYSQLI_REPORT_OFF);

$db = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$db) {
    die("Connexion impossible : " . mysqli_connect_error() . "\n");
}
mysqli_set_charset($db, 'utf8mb4');

$requetes = [
    "CREATE TABLE IF NOT EXISTS utilisateurs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        pseudo VARCHAR(50) NOT NULL UNIQUE,
        email VARCHAR(100) NOT NULL,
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

    // Relation many-to-many : un animal a plusieurs milieux, un milieu plusieurs animaux
    "CREATE TABLE IF NOT EXISTS animal_milieu (
        animal_id INT NOT NULL,
        milieu_id INT NOT NULL,
        PRIMARY KEY (animal_id, milieu_id),
        FOREIGN KEY (animal_id) REFERENCES animaux(id) ON DELETE CASCADE,
        FOREIGN KEY (milieu_id) REFERENCES milieux(id) ON DELETE CASCADE
    ) ENGINE=InnoDB",

    "INSERT IGNORE INTO milieux (nom) VALUES ('Forêt'), ('Mangrove'), ('Rivière'), ('Savane')",
];

foreach ($requetes as $sql) {
    if (!mysqli_query($db, $sql)) {
        die("Erreur SQL : " . mysqli_error($db) . "\n");
    }
}

// Compte administrateur par défaut (requête préparée : pas d'injection SQL)
$pseudo = 'admin';
$email = 'admin@example.com';
$hash = password_hash('admin1234', PASSWORD_DEFAULT);

$stmt = mysqli_prepare($db, "INSERT IGNORE INTO utilisateurs (pseudo, email, mot_de_passe, est_admin) VALUES (?, ?, ?, 1)");
mysqli_stmt_bind_param($stmt, "sss", $pseudo, $email, $hash);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

echo "Installation terminée.\n";
mysqli_close($db);
