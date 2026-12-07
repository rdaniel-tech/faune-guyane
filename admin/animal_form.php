<?php
require_once 'garde.php';
require_once '../db.php';

$id = (int) ($_GET['id'] ?? 0);
$erreur = '';
$nom = '';
$description = '';
$choisis = [];

// Tous les milieux (pour les cases à cocher)
$tous = [];
$res = mysqli_query($db, "SELECT id, nom FROM milieux ORDER BY nom");
while ($m = mysqli_fetch_assoc($res)) {
    $tous[(int) $m['id']] = $m['nom'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $description = trim($_POST['description'] ?? '');
    // On ne garde que des identifiants de milieux qui existent vraiment
    $choisis = array_values(array_intersect(array_map('intval', $_POST['milieux'] ?? []), array_keys($tous)));

    if ($nom === '' || strlen($nom) > 100) {
        $erreur = "Le nom est obligatoire (100 caractères maximum).";
    } else {
        mysqli_begin_transaction($db);

        if ($id > 0) {
            $stmt = mysqli_prepare($db, "UPDATE animaux SET nom = ?, description = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ssi", $nom, $description, $id);
            mysqli_stmt_execute($stmt);
        } else {
            $stmt = mysqli_prepare($db, "INSERT INTO animaux (nom, description) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, "ss", $nom, $description);
            mysqli_stmt_execute($stmt);
            $id = mysqli_insert_id($db);
        }
        mysqli_stmt_close($stmt);

        // Many-to-many : on efface les liens existants puis on remet ceux qui sont cochés
        $stmt = mysqli_prepare($db, "DELETE FROM animal_milieu WHERE animal_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare($db, "INSERT INTO animal_milieu (animal_id, milieu_id) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, "ii", $id, $mid);
        foreach ($choisis as $mid) {
            mysqli_stmt_execute($stmt);
        }
        mysqli_stmt_close($stmt);

        mysqli_commit($db);
        header('Location: animaux.php');
        exit;
    }
} elseif ($id > 0) {
    // Modification : on pré-remplit le formulaire
    $stmt = mysqli_prepare($db, "SELECT nom, description FROM animaux WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $animal = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$animal) {
        header('Location: animaux.php');
        exit;
    }
    $nom = $animal['nom'];
    $description = $animal['description'] ?? '';

    $stmt = mysqli_prepare($db, "SELECT milieu_id FROM animal_milieu WHERE animal_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($ligne = mysqli_fetch_assoc($res)) {
        $choisis[] = (int) $ligne['milieu_id'];
    }
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><title><?= $id > 0 ? 'Modifier' : 'Ajouter' ?> un animal</title></head>
<body>
    <h1><?= $id > 0 ? 'Modifier' : 'Ajouter' ?> un animal</h1>
    <?php include 'menu.php'; ?>

    <?php if ($erreur) { ?>
        <p style="color: red;"><?= htmlspecialchars($erreur) ?></p>
    <?php } ?>

    <form method="post">
        <p><label>Nom <input type="text" name="nom" value="<?= htmlspecialchars($nom) ?>" required></label></p>
        <p><label>Description<br>
            <textarea name="description" rows="4" cols="50"><?= htmlspecialchars($description) ?></textarea></label></p>
        <p>Milieux :</p>
        <?php foreach ($tous as $mid => $mnom) { ?>
            <label>
                <input type="checkbox" name="milieux[]" value="<?= $mid ?>" <?= in_array($mid, $choisis, true) ? 'checked' : '' ?>>
                <?= htmlspecialchars($mnom) ?>
            </label><br>
        <?php } ?>
        <p><button type="submit">Enregistrer</button></p>
    </form>
</body>
</html>
