<?php
// Connexion à MySQL sans afficher d'avertissement PHP en cas d'échec.
// Utilisé par db.php et install.php.
require_once __DIR__ . '/config.php';
mysqli_report(MYSQLI_REPORT_OFF);

// Renvoie [connexion ou null, numéro d'erreur MySQL, message d'erreur]
function essayer_connexion($utilisateur, $mot_de_passe, $base = null) {
    $db = mysqli_init();
    if (!$db) {
        return [null, 0, 'mysqli indisponible'];
    }
    if (@mysqli_real_connect($db, DB_HOST, $utilisateur, $mot_de_passe, $base)) {
        mysqli_set_charset($db, 'utf8mb4');
        return [$db, 0, ''];
    }
    return [null, mysqli_connect_errno(), mysqli_connect_error()];
}

// Codes d'erreur MySQL qui signifient « le serveur ne répond pas » (arrêté, mauvaise adresse)
function mysql_injoignable($code_erreur) {
    return in_array($code_erreur, [2002, 2003, 2005, 2006], true);
}

// Essaie le compte root avec chacun des mots de passe de config.php.
// Renvoie la connexion, ou null (et le code de la dernière erreur dans $code_erreur).
function connexion_root(&$code_erreur = 0) {
    foreach (DB_ROOT_PASSWORDS as $mot_de_passe) {
        [$db, $code_erreur] = essayer_connexion(DB_ROOT_USER, $mot_de_passe);
        if ($db) {
            return $db;
        }
        if (mysql_injoignable($code_erreur)) {
            break;
        }
    }
    return null;
}
