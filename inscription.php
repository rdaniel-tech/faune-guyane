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

    if (count($erreurs) === 0) {
        $stmt = mysqli_prepare($db, "SELECT id FROM utilisateurs WHERE pseudo = ?");
        mysqli_stmt_bind_param($stmt, "s", $pseudo);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        if (mysqli_stmt_num_rows($stmt) > 0) {
            $erreurs[] = "Ce pseudo est déjà pris.";
        }
        mysqli_stmt_close($stmt);
    }

    if (count($erreurs) === 0) {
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

$titre = 'Inscription';
require 'entete.php';
?>
<div class="row justify-content-center">
    <div class="col-md-7 col-lg-5">
        <h1 class="mb-4">Créer un compte</h1>

        <?php foreach ($erreurs as $e) { ?>
            <div class="alert alert-danger py-2"><?= htmlspecialchars($e) ?></div>
        <?php } ?>

        <form method="post" class="vstack gap-3">
            <div>
                <label for="pseudo" class="form-label">Pseudo</label>
                <input type="text" class="form-control" id="pseudo" name="pseudo" value="<?= htmlspecialchars($pseudo) ?>" required>
            </div>
            <div>
                <label for="email" class="form-label">Adresse e-mail</label>
                <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
            </div>
            <div>
                <label for="mdp" class="form-label">Mot de passe (8 caractères minimum)</label>
                <input type="password" class="form-control" id="mdp" name="mot_de_passe" required>
            </div>
            <button type="submit" class="btn btn-primary">Créer mon compte</button>
        </form>
        <p class="mt-3">Déjà inscrit ? <a href="connexion.php">Se connecter</a></p>
    </div>
</div>
<?php require 'pied.php'; ?>
