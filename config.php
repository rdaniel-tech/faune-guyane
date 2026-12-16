<?php
// Compte MySQL utilisé par le site (créé par install.php s'il n'existe pas)
define('DB_HOST', 'localhost');
define('DB_USER', 'faune');
define('DB_PASS', 'faune_mdp');
define('DB_NAME', 'faune');

// Compte administrateur MySQL, utilisé seulement par install.php (pour créer la base et
// l'utilisateur ci-dessus) et par db.php pour diagnostiquer une erreur de connexion.
// Les mots de passe sont essayés dans l'ordre : vide, puis "root" (valeurs habituelles d'UwAmp, WAMP, XAMPP).
define('DB_ROOT_USER', 'root');
define('DB_ROOT_PASSWORDS', ['', 'root']);
