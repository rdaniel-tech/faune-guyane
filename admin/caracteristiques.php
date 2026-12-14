<?php
require 'garde.php';
require_once '../db.php';

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $nom = isset($_POST['nom']) && is_string($_POST['nom']) ? trim($_POST['nom']) : '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'supprimer' && $id > 0) {
        $stmt = mysqli_prepare($db, "DELETE FROM caracteristiques WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        header('Location: caracteristiques.php');
        exit;
    }
    if (($action === 'ajouter' || $action === 'renommer') && ($nom === '' || strlen($nom) > 50)) {
        $erreur = "Le nom est obligatoire (50 caractères maximum).";
    } elseif ($action === 'ajouter') {
        $stmt = mysqli_prepare($db, "INSERT INTO caracteristiques (nom) VALUES (?)");
        mysqli_stmt_bind_param($stmt, "s", $nom);
        $ok = mysqli_stmt_execute($stmt);
        $code = mysqli_stmt_errno($stmt);
        mysqli_stmt_close($stmt);
        if ($ok) {
            header('Location: caracteristiques.php');
            exit;
        }
        $erreur = $code === 1062 ? "Cette caractéristique existe déjà." : "L'enregistrement a échoué.";
    } elseif ($action === 'renommer' && $id > 0) {
        $stmt = mysqli_prepare($db, "UPDATE caracteristiques SET nom = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $nom, $id);
        $ok = mysqli_stmt_execute($stmt);
        $code = mysqli_stmt_errno($stmt);
        mysqli_stmt_close($stmt);
        if ($ok) {
            header('Location: caracteristiques.php');
            exit;
        }
        $erreur = $code === 1062 ? "Ce nom est déjà utilisé." : "L'enregistrement a échoué.";
    }
}

$lignes = [];
$res = mysqli_query($db, "SELECT c.id, c.nom, COUNT(ac.animal_id) AS nb
        FROM caracteristiques c
        LEFT JOIN animal_caracteristique ac ON ac.caracteristique_id = c.id
        GROUP BY c.id, c.nom ORDER BY c.nom");
if ($res) {
    while ($l = mysqli_fetch_assoc($res)) {
        $lignes[] = $l;
    }
}

$base = '../';
$titre = 'Caractéristiques';
require '../entete.php';
require 'menu.php';
?>
<h1 class="mb-4">Caractéristiques</h1>

<?php if ($erreur !== '') { ?>
    <div class="alert alert-danger py-2"><?= htmlspecialchars($erreur) ?></div>
<?php } ?>

<form method="post" class="row g-2 mb-4">
    <input type="hidden" name="action" value="ajouter">
    <div class="col-sm-6 col-md-4">
        <label for="nom" class="visually-hidden">Nouvelle caractéristique</label>
        <input type="text" class="form-control" id="nom" name="nom" maxlength="50" placeholder="Nouvelle caractéristique" required>
    </div>
    <div class="col-auto"><button type="submit" class="btn btn-primary">Ajouter</button></div>
</form>

<div class="table-responsive">
    <table class="table align-middle">
        <thead><tr><th>Nom</th><th>Animaux</th><th></th></tr></thead>
        <tbody>
            <?php foreach ($lignes as $l) { ?>
                <tr>
                    <td>
                        <form method="post" class="d-flex gap-2">
                            <input type="hidden" name="action" value="renommer">
                            <input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
                            <input type="text" class="form-control form-control-sm" name="nom" maxlength="50" value="<?= htmlspecialchars($l['nom']) ?>" aria-label="Nom">
                            <button type="submit" class="btn btn-outline-secondary btn-sm">Renommer</button>
                        </form>
                    </td>
                    <td><?= (int) $l['nb'] ?></td>
                    <td class="text-end">
                        <form method="post">
                            <input type="hidden" name="action" value="supprimer">
                            <input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
</div>
<?php require '../pied.php'; ?>
