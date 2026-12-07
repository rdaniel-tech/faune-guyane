<?php
require 'garde.php';
require_once '../db.php';

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $nom = trim($_POST['nom'] ?? '');

    if ($action === 'ajouter' || $action === 'renommer') {
        if ($nom === '' || strlen($nom) > 100) {
            $erreur = "Le nom est obligatoire (100 caractères maximum).";
        } else {
            if ($action === 'ajouter') {
                $stmt = mysqli_prepare($db, "INSERT INTO milieux (nom) VALUES (?)");
                mysqli_stmt_bind_param($stmt, "s", $nom);
            } else {
                $stmt = mysqli_prepare($db, "UPDATE milieux SET nom = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "si", $nom, $id);
            }
            if (!mysqli_stmt_execute($stmt)) {
                $erreur = (mysqli_stmt_errno($stmt) === 1062)
                    ? "Un milieu porte déjà ce nom."
                    : "L'enregistrement a échoué.";
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($action === 'supprimer' && $id > 0) {
        $stmt = mysqli_prepare($db, "DELETE FROM milieux WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    if ($erreur === '') {
        header('Location: milieux.php');
        exit;
    }
}

$res = mysqli_query($db, "SELECT m.id, m.nom, COUNT(am.animal_id) AS nb
        FROM milieux m LEFT JOIN animal_milieu am ON am.milieu_id = m.id
        GROUP BY m.id ORDER BY m.nom");

$base = '../';
$titre = 'Milieux';
require '../entete.php';
require 'menu.php';
?>
<h1 class="mb-4">Milieux</h1>

<?php if ($erreur !== '') { ?>
    <div class="alert alert-danger py-2"><?= htmlspecialchars($erreur) ?></div>
<?php } ?>

<form method="post" class="row g-2 mb-4">
    <input type="hidden" name="action" value="ajouter">
    <div class="col-sm-6 col-md-5">
        <label for="nouveau" class="visually-hidden">Nom du nouveau milieu</label>
        <input type="text" class="form-control" id="nouveau" name="nom" placeholder="Nom du nouveau milieu" required>
    </div>
    <div class="col-auto"><button type="submit" class="btn btn-primary">Ajouter un milieu</button></div>
</form>

<div class="table-responsive">
<table class="table align-middle">
    <thead><tr><th>Nom</th><th>Animaux</th><th class="text-end">Actions</th></tr></thead>
    <tbody>
    <?php while ($m = mysqli_fetch_assoc($res)) { ?>
        <tr>
            <td>
                <form method="post" class="d-flex gap-2">
                    <input type="hidden" name="action" value="renommer">
                    <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                    <input type="text" class="form-control form-control-sm" name="nom" value="<?= htmlspecialchars($m['nom']) ?>" aria-label="Nom du milieu" required>
                    <button type="submit" class="btn btn-outline-secondary btn-sm">Renommer</button>
                </form>
            </td>
            <td><?= (int) $m['nb'] ?></td>
            <td class="text-end">
                <form method="post" class="d-inline" onsubmit="return confirm('Supprimer ce milieu ?');">
                    <input type="hidden" name="action" value="supprimer">
                    <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                    <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                </form>
            </td>
        </tr>
    <?php } ?>
    </tbody>
</table>
</div>
<?php require '../pied.php'; ?>
