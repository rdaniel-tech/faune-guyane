<?php
session_start();
require_once 'db.php';
require_once 'outils.php';

$max = 3;

// La sélection est gardée en session. On ne fait jamais confiance à son contenu.
$selection = [];
if (isset($_SESSION['comparaison']) && is_array($_SESSION['comparaison'])) {
    foreach ($_SESSION['comparaison'] as $valeur) {
        $n = (int) $valeur;
        if ($n > 0 && !in_array($n, $selection, true)) {
            $selection[] = $n;
        }
    }
}
$selection = array_slice($selection, 0, $max);

// Actions (ajouter, retirer, vider), puis redirection pour éviter le renvoi du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $message = '';

    if ($action === 'ajouter' && $id > 0) {
        if (in_array($id, $selection, true)) {
            $message = 'Cet animal est déjà dans le comparateur.';
        } elseif (count($selection) >= $max) {
            $message = 'Le comparateur est plein : retire un animal pour en ajouter un autre.';
        } else {
            $stmt = mysqli_prepare($db, "SELECT id FROM animaux WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            $existe = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if ($existe) {
                $selection[] = $id;
            }
        }
    } elseif ($action === 'retirer') {
        $selection = array_values(array_diff($selection, [$id]));
    } elseif ($action === 'vider') {
        $selection = [];
    }

    $_SESSION['comparaison'] = $selection;
    $_SESSION['message_comparaison'] = $message;
    header('Location: comparateur.php');
    exit;
}

$message = $_SESSION['message_comparaison'] ?? '';
unset($_SESSION['message_comparaison']);

// Chargement des animaux choisis (dans l'ordre de la sélection)
$animaux = [];
foreach ($selection as $id) {
    $stmt = mysqli_prepare($db, "SELECT a.id, a.nom, a.nom_scientifique, a.taille, a.regime, a.statut,
            GROUP_CONCAT(m.nom ORDER BY m.nom SEPARATOR '||') AS milieux
            FROM animaux a
            LEFT JOIN animal_milieu am ON am.animal_id = a.id
            LEFT JOIN milieux m ON m.id = am.milieu_id
            WHERE a.id = ?
            GROUP BY a.id");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $ligne = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if ($ligne) {
        $animaux[] = $ligne;
    }
}
// On retire de la session les animaux qui n'existent plus
$ids_choisis = array_map(function ($a) { return (int) $a['id']; }, $animaux);
$_SESSION['comparaison'] = $ids_choisis;

// Animaux que l'on peut encore ajouter
$autres = [];
if (count($animaux) < $max) {
    $res = mysqli_query($db, "SELECT id, nom FROM animaux ORDER BY nom");
    while ($ligne = mysqli_fetch_assoc($res)) {
        if (!in_array((int) $ligne['id'], $ids_choisis, true)) {
            $autres[] = $ligne;
        }
    }
}

$vide = '<span class="text-body-secondary">—</span>';
$titre = 'Comparateur - Faune de Guyane';
require 'entete.php';
?>
<h1 class="mb-1">Comparateur</h1>
<p class="text-body-secondary">Compare jusqu'à <?= (int) $max ?> animaux côte à côte.</p>

<?php if ($message !== '') { ?>
    <div class="alert alert-warning" role="alert"><?= htmlspecialchars($message) ?></div>
<?php } ?>

<?php if (count($autres) > 0) { ?>
    <form method="post" action="comparateur.php" class="row g-2 align-items-end mb-4">
        <input type="hidden" name="action" value="ajouter">
        <div class="col-sm-8 col-md-6">
            <label for="id" class="form-label">Ajouter un animal</label>
            <select class="form-select" id="id" name="id" required>
                <option value="">Choisir un animal</option>
                <?php foreach ($autres as $o) { ?>
                    <option value="<?= (int) $o['id'] ?>"><?= htmlspecialchars($o['nom']) ?></option>
                <?php } ?>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-success">Ajouter</button>
        </div>
    </form>
<?php } ?>

<?php if (count($animaux) === 0) { ?>
    <div class="vide">
        <?php if (count($autres) === 0) { ?>
            <p class="h5 mb-2">Aucun animal pour le moment.</p>
            <?php require 'vues/vide_admin.php'; ?>
        <?php } else { ?>
            <p class="h5 mb-2">Aucun animal à comparer pour le moment.</p>
            <p class="mb-0">Choisis un animal dans la liste ci-dessus, ou utilise le bouton « Comparer » sur la fiche d'un animal.</p>
        <?php } ?>
    </div>
<?php } else { ?>
    <?php if (count($animaux) === 1) { ?>
        <p class="text-body-secondary">Ajoute un deuxième animal pour comparer.</p>
    <?php } ?>
    <div class="table-responsive">
        <table class="table align-middle comparateur">
            <thead>
                <tr>
                    <th scope="col"></th>
                    <?php foreach ($animaux as $a) { ?>
                        <th scope="col">
                            <a class="h5 d-block mb-2" href="animal.php?id=<?= (int) $a['id'] ?>"><?= htmlspecialchars($a['nom']) ?></a>
                            <form method="post" action="comparateur.php">
                                <input type="hidden" name="action" value="retirer">
                                <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                <button type="submit" class="btn btn-outline-secondary btn-sm">Retirer</button>
                            </form>
                        </th>
                    <?php } ?>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <th scope="row">Milieux</th>
                    <?php foreach ($animaux as $a) {
                        $liste = $a['milieux'] !== null && $a['milieux'] !== '' ? explode('||', $a['milieux']) : []; ?>
                        <td>
                            <?php foreach ($liste as $nom_milieu) { ?>
                                <span class="etiquette" style="--c: <?= htmlspecialchars(couleur_milieu($nom_milieu)) ?>"><?= htmlspecialchars($nom_milieu) ?></span>
                            <?php } ?>
                            <?php if (count($liste) === 0) { echo $vide; } ?>
                        </td>
                    <?php } ?>
                </tr>
                <tr>
                    <th scope="row">Nom scientifique</th>
                    <?php foreach ($animaux as $a) { ?>
                        <td><?= !empty($a['nom_scientifique']) ? '<em>' . htmlspecialchars($a['nom_scientifique']) . '</em>' : $vide ?></td>
                    <?php } ?>
                </tr>
                <tr>
                    <th scope="row">Taille</th>
                    <?php foreach ($animaux as $a) { ?>
                        <td><?= !empty($a['taille']) ? htmlspecialchars($a['taille']) : $vide ?></td>
                    <?php } ?>
                </tr>
                <tr>
                    <th scope="row">Régime</th>
                    <?php foreach ($animaux as $a) { ?>
                        <td><?= !empty($a['regime']) ? htmlspecialchars($a['regime']) : $vide ?></td>
                    <?php } ?>
                </tr>
                <tr>
                    <th scope="row">Conservation</th>
                    <?php foreach ($animaux as $a) { ?>
                        <td>
                            <?php if (!empty($a['statut'])) { ?>
                                <span class="statut" style="--c: <?= htmlspecialchars(couleur_statut($a['statut'])) ?>"><?= htmlspecialchars($a['statut']) ?></span>
                            <?php } else { echo $vide; } ?>
                        </td>
                    <?php } ?>
                </tr>
            </tbody>
        </table>
    </div>
    <form method="post" action="comparateur.php">
        <input type="hidden" name="action" value="vider">
        <button type="submit" class="btn btn-link p-0">Tout retirer</button>
    </form>
<?php } ?>
<?php require 'pied.php'; ?>
