<?php
require 'garde.php';
require_once '../db.php';

$statuts = ['Préoccupation mineure', 'Quasi menacé', 'Vulnérable', 'En danger', 'En danger critique'];

$id = (int) ($_GET['id'] ?? 0);
$nom = '';
$description = '';
$nom_sci = '';
$taille = '';
$regime = '';
$statut = '';
$anecdote = '';
$coches = [];
$erreurs = [];

// Tous les milieux (pour les cases à cocher)
$tous = [];
$res = mysqli_query($db, "SELECT id, nom FROM milieux ORDER BY nom");
while ($l = mysqli_fetch_assoc($res)) {
    $tous[(int) $l['id']] = $l['nom'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $nom_sci = trim($_POST['nom_scientifique'] ?? '');
    $taille = trim($_POST['taille'] ?? '');
    $regime = trim($_POST['regime'] ?? '');
    $statut = trim($_POST['statut'] ?? '');
    $anecdote = trim($_POST['anecdote'] ?? '');
    // On ne garde que des identifiants de milieux qui existent vraiment
    $demandes = array_map('intval', (array) ($_POST['milieux'] ?? []));
    $coches = array_values(array_intersect($demandes, array_keys($tous)));

    if ($nom === '' || strlen($nom) > 100) {
        $erreurs[] = "Le nom est obligatoire (100 caractères maximum).";
    }
    if (strlen($nom_sci) > 150 || strlen($taille) > 100 || strlen($regime) > 100 || strlen($anecdote) > 1000) {
        $erreurs[] = "Un des champs est trop long.";
    }
    if ($statut !== '' && !in_array($statut, $statuts, true)) {
        $erreurs[] = "Statut de conservation invalide.";
    }

    if (count($erreurs) === 0) {
        mysqli_begin_transaction($db);
        $ok = true;

        if ($id > 0) {
            $stmt = mysqli_prepare($db, "UPDATE animaux SET nom = ?, description = ?,
                    nom_scientifique = NULLIF(?, ''), taille = NULLIF(?, ''), regime = NULLIF(?, ''),
                    statut = NULLIF(?, ''), anecdote = NULLIF(?, '') WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "sssssssi", $nom, $description, $nom_sci, $taille, $regime, $statut, $anecdote, $id);
            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        } else {
            $stmt = mysqli_prepare($db, "INSERT INTO animaux (nom, description, nom_scientifique, taille, regime, statut, anecdote)
                    VALUES (?, ?, NULLIF(?, ''), NULLIF(?, ''), NULLIF(?, ''), NULLIF(?, ''), NULLIF(?, ''))");
            mysqli_stmt_bind_param($stmt, "sssssss", $nom, $description, $nom_sci, $taille, $regime, $statut, $anecdote);
            $ok = mysqli_stmt_execute($stmt);
            $id = (int) mysqli_stmt_insert_id($stmt);
            mysqli_stmt_close($stmt);
        }

        if ($ok) {
            $stmt = mysqli_prepare($db, "DELETE FROM animal_milieu WHERE animal_id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        foreach ($coches as $mid) {
            if (!$ok) { break; }
            $stmt = mysqli_prepare($db, "INSERT INTO animal_milieu (animal_id, milieu_id) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, "ii", $id, $mid);
            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }

        if ($ok) {
            mysqli_commit($db);
            header('Location: animaux.php');
            exit;
        }
        mysqli_rollback($db);
        $erreurs[] = "L'enregistrement a échoué.";
    }
} elseif ($id > 0) {
    $stmt = mysqli_prepare($db, "SELECT nom, description, nom_scientifique, taille, regime, statut, anecdote FROM animaux WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $a = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$a) {
        header('Location: animaux.php');
        exit;
    }
    $nom = $a['nom'];
    $description = $a['description'] ?? '';
    $nom_sci = $a['nom_scientifique'] ?? '';
    $taille = $a['taille'] ?? '';
    $regime = $a['regime'] ?? '';
    $statut = $a['statut'] ?? '';
    $anecdote = $a['anecdote'] ?? '';

    $stmt = mysqli_prepare($db, "SELECT milieu_id FROM animal_milieu WHERE animal_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $r = mysqli_stmt_get_result($stmt);
    while ($l = mysqli_fetch_assoc($r)) {
        $coches[] = (int) $l['milieu_id'];
    }
    mysqli_stmt_close($stmt);
}

$base = '../';
$titre = $id > 0 ? 'Modifier un animal' : 'Ajouter un animal';
require '../entete.php';
require 'menu.php';
?>
<div class="row">
    <div class="col-lg-8">
        <h1 class="mb-4"><?= htmlspecialchars($titre) ?></h1>

        <?php foreach ($erreurs as $e) { ?>
            <div class="alert alert-danger py-2"><?= htmlspecialchars($e) ?></div>
        <?php } ?>

        <form method="post" class="vstack gap-3">
            <div>
                <label for="nom" class="form-label">Nom</label>
                <input type="text" class="form-control" id="nom" name="nom" value="<?= htmlspecialchars($nom) ?>" required>
            </div>
            <div>
                <label for="nom_scientifique" class="form-label">Nom scientifique</label>
                <input type="text" class="form-control" id="nom_scientifique" name="nom_scientifique" value="<?= htmlspecialchars($nom_sci) ?>" placeholder="Panthera onca">
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="taille" class="form-label">Taille</label>
                    <input type="text" class="form-control" id="taille" name="taille" value="<?= htmlspecialchars($taille) ?>" placeholder="Environ 1,5 m">
                </div>
                <div class="col-md-6">
                    <label for="regime" class="form-label">Régime alimentaire</label>
                    <input type="text" class="form-control" id="regime" name="regime" value="<?= htmlspecialchars($regime) ?>" placeholder="Carnivore">
                </div>
            </div>
            <div>
                <label for="statut" class="form-label">Statut de conservation</label>
                <select class="form-select" id="statut" name="statut">
                    <option value="">Non précisé</option>
                    <?php foreach ($statuts as $s) { ?>
                        <option value="<?= htmlspecialchars($s) ?>" <?= $statut === $s ? 'selected' : '' ?>><?= htmlspecialchars($s) ?></option>
                    <?php } ?>
                </select>
            </div>
            <div>
                <label for="description" class="form-label">Description</label>
                <textarea class="form-control" id="description" name="description" rows="4"><?= htmlspecialchars($description) ?></textarea>
            </div>
            <div>
                <label for="anecdote" class="form-label">Le savais-tu ?</label>
                <textarea class="form-control" id="anecdote" name="anecdote" rows="2" maxlength="1000"><?= htmlspecialchars($anecdote) ?></textarea>
            </div>
            <fieldset>
                <legend class="fs-6">Milieux où vit l'animal</legend>
                <?php foreach ($tous as $mid => $mnom) { ?>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="checkbox" id="m<?= $mid ?>" name="milieux[]" value="<?= $mid ?>" <?= in_array($mid, $coches, true) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="m<?= $mid ?>"><?= htmlspecialchars($mnom) ?></label>
                    </div>
                <?php } ?>
            </fieldset>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
                <a class="btn btn-outline-secondary" href="animaux.php">Annuler</a>
            </div>
        </form>
    </div>
</div>
<?php require '../pied.php'; ?>
