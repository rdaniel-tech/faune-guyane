<?php
require 'garde.php';
require_once '../db.php';

// Valider, refuser ou supprimer une observation, puis redirection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($id > 0) {
        if ($action === 'valider' || $action === 'refuser') {
            $statut = $action === 'valider' ? 'validee' : 'refusee';
            $stmt = mysqli_prepare($db, "UPDATE observations SET statut = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "si", $statut, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        } elseif ($action === 'supprimer') {
            $stmt = mysqli_prepare($db, "DELETE FROM observations WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
    header('Location: observations.php');
    exit;
}

// Les observations en attente d'abord
$lignes = [];
$res = mysqli_query($db, "SELECT o.id, o.commune, o.date_observation, o.commentaire, o.statut, a.nom AS animal, u.pseudo
        FROM observations o
        JOIN animaux a ON a.id = o.animal_id
        JOIN utilisateurs u ON u.id = o.utilisateur_id
        ORDER BY (o.statut = 'attente') DESC, o.date_creation DESC, o.id DESC LIMIT 100");
if ($res) {
    while ($l = mysqli_fetch_assoc($res)) {
        $lignes[] = $l;
    }
}
$en_attente = 0;
foreach ($lignes as $l) {
    if ($l['statut'] === 'attente') {
        $en_attente++;
    }
}
$etats = [
    'attente' => ['En attente', 'text-bg-warning'],
    'validee' => ['Validée', 'text-bg-success'],
    'refusee' => ['Refusée', 'text-bg-secondary'],
];

$base = '../';
$titre = 'Observations';
require '../entete.php';
require 'menu.php';
?>
<h1 class="mb-1">Observations</h1>
<p class="text-secondary mb-4"><?= (int) $en_attente ?> en attente de validation.</p>

<?php if (count($lignes) === 0) { ?>
    <p>Aucune observation pour le moment.</p>
<?php } else { ?>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr><th>Animal</th><th>Lieu et date</th><th>Auteur</th><th>Commentaire</th><th>État</th><th></th></tr>
            </thead>
            <tbody>
                <?php foreach ($lignes as $l) { ?>
                    <tr>
                        <td><?= htmlspecialchars($l['animal']) ?></td>
                        <td><?= htmlspecialchars($l['commune']) ?><br><small class="text-secondary"><?= htmlspecialchars(implode('/', array_reverse(explode('-', substr($l['date_observation'], 0, 10))))) ?></small></td>
                        <td><?= htmlspecialchars($l['pseudo']) ?></td>
                        <td><?= htmlspecialchars($l['commentaire'] ?? '') ?></td>
                        <td><span class="badge <?= $etats[$l['statut']][1] ?? 'text-bg-secondary' ?>"><?= htmlspecialchars($etats[$l['statut']][0] ?? $l['statut']) ?></span></td>
                        <td class="text-end">
                            <form method="post" class="d-inline-flex gap-1">
                                <input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
                                <?php if ($l['statut'] !== 'validee') { ?>
                                    <button type="submit" name="action" value="valider" class="btn btn-success btn-sm">Valider</button>
                                <?php } ?>
                                <?php if ($l['statut'] !== 'refusee') { ?>
                                    <button type="submit" name="action" value="refuser" class="btn btn-outline-secondary btn-sm">Refuser</button>
                                <?php } ?>
                                <button type="submit" name="action" value="supprimer" class="btn btn-outline-danger btn-sm">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
<?php } ?>
<?php require '../pied.php'; ?>
