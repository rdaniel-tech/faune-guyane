<?php
session_start();
require_once 'db.php';

$erreur = '';
$pseudo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pseudo = trim($_POST['pseudo'] ?? '');
    $mdp = $_POST['mot_de_passe'] ?? '';

    $stmt = mysqli_prepare($db, "SELECT id, pseudo, mot_de_passe, est_admin FROM utilisateurs WHERE pseudo = ?");
    mysqli_stmt_bind_param($stmt, "s", $pseudo);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $u = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if ($u && password_verify($mdp, $u['mot_de_passe'])) {
        session_regenerate_id(true);
        $_SESSION['id'] = (int) $u['id'];
        $_SESSION['pseudo'] = $u['pseudo'];
        $_SESSION['est_admin'] = (int) $u['est_admin'] === 1;
        header('Location: index.php');
        exit;
    }
    $erreur = "Pseudo ou mot de passe incorrect.";
}

$titre = 'Connexion';
require 'entete.php';
?>
<div class="row justify-content-center">
    <div class="col-md-7 col-lg-5">
        <h1 class="mb-4">Connexion</h1>

        <?php if ($erreur !== '') { ?>
            <div class="alert alert-danger py-2"><?= htmlspecialchars($erreur) ?></div>
        <?php } ?>

        <form method="post" class="vstack gap-3">
            <div>
                <label for="pseudo" class="form-label">Pseudo</label>
                <input type="text" class="form-control" id="pseudo" name="pseudo" value="<?= htmlspecialchars($pseudo) ?>" required>
            </div>
            <div>
                <label for="mdp" class="form-label">Mot de passe</label>
                <input type="password" class="form-control" id="mdp" name="mot_de_passe" required>
            </div>
            <button type="submit" class="btn btn-primary">Se connecter</button>
        </form>
        <p class="mt-3">Pas encore de compte ? <a href="inscription.php">S'inscrire</a></p>
    </div>
</div>
<?php require 'pied.php'; ?>
