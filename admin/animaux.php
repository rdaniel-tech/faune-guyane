<?php
require_once 'garde.php';
require_once '../db.php';

// Suppression (POST uniquement)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['supprimer_id'])) {
    $sid = (int) $_POST['supprimer_id'];
    $stmt = mysqli_prepare($db, "DELETE FROM animaux WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $sid);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header('Location: animaux.php');
    exit;
}

$resultat = mysqli_query($db, "SELECT a.id, a.nom,
        GROUP_CONCAT(m.nom ORDER BY m.nom SEPARATOR ', ') AS milieux
    FROM animaux a
    LEFT JOIN animal_milieu am ON am.animal_id = a.id
    LEFT JOIN milieux m ON m.id = am.milieu_id
    GROUP BY a.id ORDER BY a.nom");
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><title>Animaux</title></head>
<body>
    <h1>Animaux</h1>
    <?php include 'menu.php'; ?>
    <p><a href="animal_form.php">+ Ajouter un animal</a></p>

    <table border="1" cellpadding="6">
        <tr><th>Nom</th><th>Milieux</th><th>Actions</th></tr>
        <?php while ($a = mysqli_fetch_assoc($resultat)) { ?>
            <tr>
                <td><?= htmlspecialchars($a['nom']) ?></td>
                <td><?= htmlspecialchars($a['milieux'] ?? '') ?></td>
                <td>
                    <a href="animal_form.php?id=<?= (int) $a['id'] ?>">Modifier</a>
                    <form method="post" style="display:inline;"
                          onsubmit="return confirm('Supprimer cet animal ?');">
                        <input type="hidden" name="supprimer_id" value="<?= (int) $a['id'] ?>">
                        <button type="submit">Supprimer</button>
                    </form>
                </td>
            </tr>
        <?php } ?>
    </table>
</body>
</html>
