<?php
// Installation : crée la base, l'utilisateur MySQL du site, les tables, les milieux et le compte admin.
// Peut être relancé sans danger : rien n'est écrasé, les colonnes manquantes sont ajoutées.
header('Content-Type: text/plain; charset=utf-8');
require_once __DIR__ . '/connexion_mysql.php';

// Le nom de la base et de l'utilisateur viennent de config.php : on vérifie qu'ils sont simples
if (!preg_match('/^[A-Za-z0-9_]+$/', DB_NAME) || !preg_match('/^[A-Za-z0-9_]+$/', DB_USER)) {
    exit("Nom de base ou d'utilisateur invalide dans config.php (lettres, chiffres et _ seulement).\n");
}

// 1. Avec le compte root (mot de passe vide, puis "root") : base + utilisateur du site
$root = connexion_root($code_root);
if (!$root && mysql_injoignable($code_root)) {
    echo "MySQL ne répond pas : vérifie qu'il est démarré (dans UwAmp : voyant MySQL au vert)\n";
    echo "et que DB_HOST est correct dans config.php (« localhost » par défaut).\n";
    exit(1);
}
if ($root) {
    echo "Connexion avec le compte " . DB_ROOT_USER . " : OK\n";
    $base = "`" . DB_NAME . "`";
    $mdp = mysqli_real_escape_string($root, DB_PASS);
    if (!mysqli_query($root, "CREATE DATABASE IF NOT EXISTS $base CHARACTER SET utf8mb4")) {
        exit("Création de la base impossible : " . mysqli_error($root) . "\n");
    }
    // 'localhost' et '127.0.0.1' : selon le système, PHP arrive par l'un ou par l'autre
    foreach (['localhost', '127.0.0.1'] as $hote) {
        $compte = "'" . DB_USER . "'@'$hote'";
        if (!mysqli_query($root, "CREATE USER IF NOT EXISTS $compte IDENTIFIED BY '$mdp'")
            || !mysqli_query($root, "GRANT ALL PRIVILEGES ON $base.* TO $compte")) {
            exit("Création de l'utilisateur " . DB_USER . " impossible : " . mysqli_error($root) . "\n");
        }
    }
    echo "Base « " . DB_NAME . " » et utilisateur « " . DB_USER . " » (créés s'ils n'existaient pas) : OK\n";
    mysqli_close($root);
} else {
    echo "Compte " . DB_ROOT_USER . " inutilisable (mots de passe essayés : ceux de DB_ROOT_PASSWORDS dans config.php).\n";
    echo "On continue avec le compte " . DB_USER . ", qui doit déjà exister.\n";
}

// 2. La suite se fait avec le compte du site : cela vérifie aussi qu'il fonctionne
[$db, $code_erreur, $message_erreur] = essayer_connexion(DB_USER, DB_PASS);
if (!$db) {
    echo "Connexion avec le compte " . DB_USER . " impossible : $message_erreur\n";
    if ($root && $code_erreur === 1045) {
        echo "L'utilisateur " . DB_USER . " existait déjà avec un autre mot de passe : il n'a pas été modifié.\n";
        echo "Soit tu mets son mot de passe dans config.php (DB_PASS), soit tu le changes en root :\n";
        echo "  ALTER USER '" . DB_USER . "'@'localhost' IDENTIFIED BY '...';\n";
    } elseif (!$root) {
        echo "Mets dans config.php un mot de passe root valide (DB_ROOT_PASSWORDS) ou les identifiants d'un compte existant (voir README).\n";
    }
    exit(1);
}
// Sans root, l'utilisateur doit pouvoir créer la base lui-même, ou elle doit déjà exister
mysqli_query($db, "CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4");
if (!mysqli_select_db($db, DB_NAME)) {
    echo "La base « " . DB_NAME . " » n'existe pas et l'utilisateur " . DB_USER . " ne peut pas la créer.\n";
    echo "Crée-la avec un compte administrateur MySQL (voir README).\n";
    exit(1);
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

// ---- Fonctionnalités ajoutées : catégories, caractéristiques, observations, résultats du quiz ----
$requetes_suite = [
    "CREATE TABLE IF NOT EXISTS caracteristiques (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(50) NOT NULL UNIQUE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS animal_caracteristique (
        animal_id INT NOT NULL,
        caracteristique_id INT NOT NULL,
        PRIMARY KEY (animal_id, caracteristique_id),
        FOREIGN KEY (animal_id) REFERENCES animaux(id) ON DELETE CASCADE,
        FOREIGN KEY (caracteristique_id) REFERENCES caracteristiques(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS observations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        utilisateur_id INT NOT NULL,
        animal_id INT NOT NULL,
        commune VARCHAR(60) NOT NULL,
        date_observation DATE NOT NULL,
        commentaire VARCHAR(500) NULL,
        statut VARCHAR(10) NOT NULL DEFAULT 'attente',
        date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
        FOREIGN KEY (animal_id) REFERENCES animaux(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS resultats_quiz (
        id INT AUTO_INCREMENT PRIMARY KEY,
        utilisateur_id INT NOT NULL,
        score TINYINT NOT NULL,
        nb_questions TINYINT NOT NULL,
        date_quiz TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "INSERT IGNORE INTO caracteristiques (nom) VALUES ('Nocturne'), ('Aquatique'), ('Arboricole'), ('Venimeux ou toxique')",
];
foreach ($requetes_suite as $sql_suite) {
    if (!mysqli_query($db, $sql_suite)) {
        echo "Erreur : " . mysqli_error($db) . "\n";
        exit(1);
    }
}
$colonnes_suite = mysqli_query($db, "SHOW COLUMNS FROM animaux LIKE 'categorie'");
if ($colonnes_suite && mysqli_num_rows($colonnes_suite) === 0) {
    mysqli_query($db, "ALTER TABLE animaux ADD categorie VARCHAR(40) NULL");
}
echo "Carnet d'observations, classement du quiz et catégories : OK\n";
// ---- Présentation des milieux (page de chaque milieu) ----
foreach (['description' => 'TEXT NULL', 'fait_cle' => 'VARCHAR(255) NULL'] as $colonne_milieu => $definition_milieu) {
    $colonnes_milieu = mysqli_query($db, "SHOW COLUMNS FROM milieux LIKE '" . $colonne_milieu . "'");
    if ($colonnes_milieu && mysqli_num_rows($colonnes_milieu) === 0) {
        mysqli_query($db, "ALTER TABLE milieux ADD " . $colonne_milieu . " " . $definition_milieu);
    }
}
echo "Présentation des milieux : OK\n";
echo "Installation terminée.\n";
