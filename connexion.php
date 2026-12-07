<?php
session_start();
require_once 'db.php';

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pseudo = trim($_POST['pseudo'] ?? '');
    $mdp = $_POST['mot_de_passe'] ?? '';

    $stmt = mysqli_prepare($db, "SELECT id, mot_de_passe, est_admin FROM utilisateurs WHERE pseudo = ?");
    mysqli_stmt_bind_param($stmt, "s", $pseudo);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $utilisateur = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if ($utilisateur && password_verify($mdp, $utilisateur['mot_de_passe'])) {
        session_regenerate_id(true);
        $_SESSION['id'] = $utilisateur['id'];
        $_SESSION['pseudo'] = $pseudo;
        $_SESSION['est_admin'] = $utilisateur['est_admin'];
        header('Location: index.php');
        exit;
    }
    // Même message dans les deux cas : on ne révèle pas si le pseudo existe
    $erreur = "Pseudo ou mot de passe incorrect.";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion</title>
</head>
<body>
    <h1>Connexion</h1>
    <?php include 'nav.php'; ?>

    <?php if ($erreur) { ?>
        <p style="color: red;"><?= htmlspecialchars($erreur) ?></p>
    <?php } ?>

    <form method="post">
        <p><label>Pseudo <input type="text" name="pseudo" required></label></p>
        <p><label>Mot de passe <input type="password" name="mot_de_passe" required></label></p>
        <button type="submit">Se connecter</button>
    </form>
</body>
</html>
