<?php
// Variables facultatives définies par la page avant l'inclusion :
//   $titre           titre de l'onglet
//   $base            '' pour les pages à la racine, '../' pour celles du dossier admin
//   $pleine_largeur  true si la page gère elle-même son conteneur (page d'accueil)
$base = $base ?? '';
$titre = $titre ?? 'Faune de Guyane';
$est_sombre = (($_COOKIE['theme'] ?? 'clair') === 'sombre');
?>
<!DOCTYPE html>
<html lang="fr" data-bs-theme="<?= $est_sombre ? 'dark' : 'light' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($titre) ?></title>
    <link rel="stylesheet" href="<?= $base ?>assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= $base ?>assets/css/style.css">
    <link rel="stylesheet" href="<?= $base ?>assets/css/finitions.css">
</head>
<body>
<nav class="navbar navbar-expand site-nav" data-bs-theme="dark">
    <div class="container flex-wrap gap-2 py-1">
        <a class="navbar-brand" href="<?= $base ?>index.php">Faune de Guyane</a>
        <ul class="navbar-nav me-auto">
            <li class="nav-item"><a class="nav-link" href="<?= $base ?>index.php">Accueil</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= $base ?>quiz.php">Quiz</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= $base ?>carte.php">Carte</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= $base ?>observations.php">Observations</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= $base ?>comparateur.php">Comparateur<?php if (!empty($_SESSION["comparaison"]) && is_array($_SESSION["comparaison"])) { ?> <span class="badge text-bg-secondary"><?= count($_SESSION["comparaison"]) ?></span><?php } ?></a></li>
            <?php if (isset($_SESSION["id"])) { ?><li class="nav-item"><a class="nav-link" href="<?= $base ?>mes_favoris.php">Mes favoris</a></li><?php } ?>
            <?php if (!empty($_SESSION['est_admin'])) { ?>
                <li class="nav-item"><a class="nav-link" href="<?= $base ?>admin/index.php">Administration</a></li>
            <?php } ?>
        </ul>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <?php if (isset($_SESSION['id'])) { ?>
                <span class="navbar-text"><?= htmlspecialchars($_SESSION['pseudo']) ?></span>
                <a class="btn btn-outline-light btn-sm" href="<?= $base ?>deconnexion.php">Déconnexion</a>
                <form method="post" action="<?= $base ?>supprimer_compte.php"
                      onsubmit="return confirm('Supprimer définitivement ton compte ?');">
                    <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer mon compte</button>
                </form>
            <?php } else { ?>
                <a class="btn btn-outline-light btn-sm" href="<?= $base ?>inscription.php">Inscription</a>
                <a class="btn btn-light btn-sm" href="<?= $base ?>connexion.php">Connexion</a>
            <?php } ?>
            <form method="post" action="<?= $base ?>preferences.php" class="btn-group btn-group-sm">
                <button type="submit" name="theme" value="clair" class="btn btn-outline-light">Clair</button>
                <button type="submit" name="theme" value="sombre" class="btn btn-outline-light">Sombre</button>
                <button type="submit" name="reinitialiser" value="1" class="btn btn-outline-light">Réinitialiser</button>
            </form>
        </div>
    </div>
</nav>
<?php if (empty($pleine_largeur)) { ?>
<main class="container py-4">
<?php } ?>
