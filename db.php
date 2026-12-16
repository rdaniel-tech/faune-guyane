<?php
require_once __DIR__ . '/connexion_mysql.php';

[$db, $code_erreur, $message_erreur] = essayer_connexion(DB_USER, DB_PASS, DB_NAME);
if (!$db) {
    // Le site ne tourne jamais avec root : root sert seulement à comprendre ce qui ne va pas.
    $root = mysql_injoignable($code_erreur) ? null : connexion_root();
    $base_install = realpath(dirname($_SERVER['SCRIPT_FILENAME'])) === __DIR__ ? '' : '../';

    if (mysql_injoignable($code_erreur)) {
        $titre_aide = "MySQL ne répond pas";
        $conseils = [
            "Vérifie que le serveur MySQL est démarré (dans UwAmp : bouton « Start », voyant MySQL au vert).",
            "Vérifie l'adresse du serveur dans config.php (DB_HOST, « localhost » par défaut).",
        ];
        $installer = false;
    } elseif ($root) {
        mysqli_close($root);
        $titre_aide = "Le site n'est pas encore installé";
        $conseils = $code_erreur === 1049
            ? ["La base « " . DB_NAME . " » n'existe pas encore."]
            : ["L'utilisateur MySQL « " . DB_USER . " » n'existe pas encore, ou son mot de passe ne correspond pas à config.php."];
        $conseils[] = "Lance l'installation : elle crée la base, l'utilisateur et les tables.";
        $installer = true;
    } else {
        $titre_aide = "Connexion à la base impossible";
        $conseils = [
            "Le compte « " . DB_USER . " » défini dans config.php est refusé par MySQL.",
            "Le compte « " . DB_ROOT_USER . " » n'a pas pu être utilisé non plus pour lancer l'installation.",
            "Mets les bons identifiants dans config.php (DB_USER, DB_PASS, DB_ROOT_PASSWORDS), puis lance l'installation. Le README explique comment faire.",
        ];
        $installer = true;
    }

    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($titre_aide) ?> - Faune de Guyane</title>
    <link rel="stylesheet" href="<?= $base_install ?>assets/css/bootstrap.min.css">
</head>
<body class="bg-body-tertiary">
<main class="container py-5" style="max-width: 44rem">
    <h1 class="h3 mb-3"><?= htmlspecialchars($titre_aide) ?></h1>
    <ul>
        <?php foreach ($conseils as $conseil) { ?>
            <li class="mb-2"><?= htmlspecialchars($conseil) ?></li>
        <?php } ?>
    </ul>
    <?php if ($installer) { ?>
        <p><a class="btn btn-success" href="<?= $base_install ?>install.php">Lancer l'installation</a></p>
        <p class="text-secondary small">Ou, en ligne de commande dans le dossier du site : <code>php install.php</code></p>
    <?php } ?>
    <p class="text-secondary small mb-0">Détail technique : erreur MySQL <?= (int) $code_erreur ?> (<?= htmlspecialchars($message_erreur) ?>)</p>
</main>
</body>
</html>
<?php
    exit;
}
