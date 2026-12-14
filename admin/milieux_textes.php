<?php
require 'garde.php';
require_once '../db.php';

$erreur = '';
$ok = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $description = isset($_POST['description']) && is_string($_POST['description']) ? trim($_POST['description']) : '';
    $fait = isset($_POST['fait_cle']) && is_string($_POST['fait_cle']) ? trim($_POST['fait_cle']) : '';
    if ($id <= 0) {
        $erreur = "Milieu inconnu.";
    } elseif (strlen($description) > 3000 || strlen($fait) > 255) {
        $erreur = "Un des textes est trop long (3000 caractères pour la présentation, 255 pour « À retenir »).";
    } else {
        $stmt = mysqli_prepare($db, "UPDATE milieux SET description = NULLIF(?, ''), fait_cle = NULLIF(?, '') WHERE id = ?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ssi", $description, $fait, $id);
            $reussi = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $ok = $reussi ? "Texte enregistré." : '';
            $erreur = $reussi ? '' : "L'enregistrement a échoué.";
        } else {
            $erreur = "La base doit être mise à jour : ouvre install.php une fois.";
        }
    }
}

$lignes = [];
$res = mysqli_query($db, "SELECT id, nom, description, fait_cle FROM milieux ORDER BY nom");
if ($res) {
    while ($l = mysqli_fetch_assoc($res)) {
        $lignes[] = $l;
    }
}

$base = '../';
$titre = 'Textes des milieux';
require '../entete.php';
require 'menu.php';
?>
<h1 class="mb-1">Textes des milieux</h1>
<p class="text-secondary mb-4">Ce texte s'affiche sur la page de chaque milieu. Sépare les paragraphes par une ligne vide.</p>

<?php if ($ok !== '') { ?>
    <div class="alert alert-success py-2" role="status"><?= htmlspecialchars($ok) ?></div>
<?php } ?>
<?php if ($erreur !== '') { ?>
    <div class="alert alert-danger py-2"><?= htmlspecialchars($erreur) ?></div>
<?php } ?>

<?php foreach ($lignes as $l) { ?>
    <form method="post" class="vstack gap-2 mb-5">
        <input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
        <h2 class="h5 mb-0"><?= htmlspecialchars($l['nom']) ?></h2>
        <div>
            <label for="d<?= (int) $l['id'] ?>" class="form-label">Présentation</label>
            <textarea class="form-control" id="d<?= (int) $l['id'] ?>" name="description" rows="6" maxlength="3000"><?= htmlspecialchars($l['description'] ?? '') ?></textarea>
        </div>
        <div>
            <label for="f<?= (int) $l['id'] ?>" class="form-label">À retenir (une phrase)</label>
            <input type="text" class="form-control" id="f<?= (int) $l['id'] ?>" name="fait_cle" maxlength="255" value="<?= htmlspecialchars($l['fait_cle'] ?? '') ?>">
        </div>
        <div><button type="submit" class="btn btn-primary">Enregistrer</button> <a class="btn btn-link" href="../milieu.php?id=<?= (int) $l['id'] ?>">Voir la page</a></div>
    </form>
<?php } ?>
<?php require '../pied.php'; ?>
