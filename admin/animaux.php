<?php
require 'garde.php';
require_once '../db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['supprimer'] ?? 0);
    if ($id > 0) {
        $stmt = mysqli_prepare($db, "DELETE FROM animaux WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    header('Location: animaux.php');
    exit;
}

$res = mysqli_query($db, "SELECT a.id, a.nom, GROUP_CONCAT(m.nom ORDER BY m.nom SEPARATOR ', ') AS milieux
        FROM animaux a
        LEFT JOIN animal_milieu am ON am.animal_id = a.id
        LEFT JOIN milieux m ON m.id = am.milieu_id
        GROUP BY a.id ORDER BY a.nom");
$nb_animaux = mysqli_num_rows($res);

$base = '../';
$titre = 'Animaux';
require '../entete.php';
require 'menu.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="mb-0">Animaux</h1>
    <a class="btn btn-primary" href="animal_form.php">Ajouter un animal</a>
</div>
<?php if ($nb_animaux === 0) { ?>
<div class="vide">
    <p class="h5 mb-2">Aucun animal pour le moment.</p>
    <?php require '../vues/vide_admin.php'; ?>
</div>
<?php } else { ?>
<div class="table-responsive">
<table class="table align-middle">
    <thead><tr><th>Nom</th><th>Milieux</th><th class="text-end">Actions</th></tr></thead>
    <tbody>
    <?php while ($a = mysqli_fetch_assoc($res)) { ?>
        <tr>
            <td><?= htmlspecialchars($a['nom']) ?></td>
            <td><?= htmlspecialchars($a['milieux'] ?? '') ?></td>
            <td class="text-end">
                <a class="btn btn-outline-secondary btn-sm" href="animal_form.php?id=<?= (int) $a['id'] ?>">Modifier</a>
                <form method="post" class="d-inline" onsubmit="return confirm('Supprimer cet animal ?');">
                    <button type="submit" name="supprimer" value="<?= (int) $a['id'] ?>" class="btn btn-outline-danger btn-sm">Supprimer</button>
                </form>
            </td>
        </tr>
    <?php } ?>
    </tbody>
</table>
</div>
<?php } ?>
<?php require '../pied.php'; ?>
