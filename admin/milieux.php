<?php
require_once 'garde.php';
require_once '../db.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $nom = trim($_POST['nom'] ?? '');
    $mid = (int) ($_POST['id'] ?? 0);
    $ok = true;

    if ($action === 'ajouter' || $action === 'renommer') {
        if ($nom === '' || strlen($nom) > 100) {
            $message = "Le nom est obligatoire (100 caractères maximum).";
            $ok = false;
        } elseif ($action === 'ajouter') {
            $stmt = mysqli_prepare($db, "INSERT INTO milieux (nom) VALUES (?)");
            mysqli_stmt_bind_param($stmt, "s", $nom);
        } else {
            $stmt = mysqli_prepare($db, "UPDATE milieux SET nom = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "si", $nom, $mid);
        }
    } elseif ($action === 'supprimer') {
        $stmt = mysqli_prepare($db, "DELETE FROM milieux WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $mid);
    } else {
        $ok = false;
    }

    if ($ok) {
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            header('Location: milieux.php');
            exit;
        }
        // 1062 = valeur déjà existante (le nom est UNIQUE)
        $message = mysqli_stmt_errno($stmt) === 1062 ? "Ce milieu existe déjà." : "Erreur lors de l'enregistrement.";
        mysqli_stmt_close($stmt);
    }
}

$resultat = mysqli_query($db, "SELECT id, nom FROM milieux ORDER BY nom");
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><title>Milieux</title></head>
<body>
    <h1>Milieux</h1>
    <?php include 'menu.php'; ?>

    <?php if ($message) { ?>
        <p style="color: red;"><?= htmlspecialchars($message) ?></p>
    <?php } ?>

    <form method="post">
        <input type="hidden" name="action" value="ajouter">
        <input type="text" name="nom" placeholder="Nouveau milieu" required>
        <button type="submit">Ajouter</button>
    </form>

    <table border="1" cellpadding="6">
        <tr><th>Nom</th><th>Actions</th></tr>
        <?php while ($m = mysqli_fetch_assoc($resultat)) { ?>
            <tr>
                <td>
                    <form method="post" style="display:inline;">
                        <input type="hidden" name="action" value="renommer">
                        <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                        <input type="text" name="nom" value="<?= htmlspecialchars($m['nom']) ?>" required>
                        <button type="submit">Renommer</button>
                    </form>
                </td>
                <td>
                    <form method="post" style="display:inline;"
                          onsubmit="return confirm('Supprimer ce milieu ?');">
                        <input type="hidden" name="action" value="supprimer">
                        <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                        <button type="submit">Supprimer</button>
                    </form>
                </td>
            </tr>
        <?php } ?>
    </table>
</body>
</html>
