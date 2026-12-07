<?php
session_start();
require_once 'db.php';

$erreurs = [];
$pseudo = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pseudo = trim($_POST['pseudo'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $mdp = $_POST['mot_de_passe'] ?? '';

    if (strlen($pseudo) < 3 || strlen($pseudo) > 50) {
        $erreurs[] = "Le pseudo doit faire entre 3 et 50 caractères.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = "L'adresse e-mail n'est pas valide.";
    }
    if (strlen($mdp) < 8) {
        $erreurs[] = "Le mot de passe doit faire au moins 8 caractères.";
    }

    if (!$erreurs) {
        $stmt = mysqli_prepare($db, "SELECT id FROM utilisateurs WHERE pseudo = ?");
        mysqli_stmt_bind_param($stmt, "s", $pseudo);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if (mysqli_fetch_assoc($res)) {
            $erreurs[] = "Ce pseudo est déjà pris.";
        }
        mysqli_stmt_close($stmt);
    }

    if (!$erreurs) {
        $hash = password_hash($mdp, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($db, "INSERT INTO utilisateurs (pseudo, email, mot_de_passe) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sss", $pseudo, $email, $hash);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        require_once 'envoyer_mail.php';
        mail_bienvenue($email, $pseudo);
        header('Location: connexion.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Inscription</title>
</head>
<body>
    <h1>Inscription</h1>
    <?php include 'nav.php'; ?>

    <?php foreach ($erreurs as $erreur) { ?>
        <p style="color: red;"><?= htmlspecialchars($erreur) ?></p>
    <?php } ?>

    <form method="post">
        <p><label>Pseudo <input type="text" name="pseudo" value="<?= htmlspecialchars($pseudo) ?>" required></label></p>
        <p><label>E-mail <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" required></label></p>
        <p><label>Mot de passe <input type="password" name="mot_de_passe" required></label></p>
        <button type="submit">Créer mon compte</button>
    </form>
</body>
</html>
