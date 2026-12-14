<?php
session_start();
require_once 'db.php';
require_once 'outils.php';

// Animal au hasard : on choisit un animal et on redirige vers sa page
if (isset($_GET['hasard'])) {
    $res = mysqli_query($db, "SELECT id FROM animaux ORDER BY RAND() LIMIT 1");
    $ligne = mysqli_fetch_assoc($res);
    header('Location: ' . ($ligne ? 'animal.php?id=' . (int) $ligne['id'] : 'index.php'));
    exit;
}

$id = (int) ($_GET['id'] ?? 0);

$stmt = mysqli_prepare($db, "SELECT a.id, a.nom, a.description, a.nom_scientifique, a.taille, a.regime, a.statut, a.anecdote,
        GROUP_CONCAT(m.nom ORDER BY m.nom SEPARATOR '||') AS milieux
        FROM animaux a
        LEFT JOIN animal_milieu am ON am.animal_id = a.id
        LEFT JOIN milieux m ON m.id = am.milieu_id
        WHERE a.id = ?
        GROUP BY a.id");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$animal = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$animal) {
    http_response_code(404);
    $titre = 'Animal introuvable';
    require 'entete.php';
    echo '<h1>Animal introuvable</h1><p><a href="index.php">Retour à la liste des animaux</a></p>';
    require 'pied.php';
    exit;
}

$liste = $animal['milieux'] !== null && $animal['milieux'] !== '' ? explode('||', $animal['milieux']) : [];
$couleur = count($liste) > 0 ? couleur_milieu($liste[0]) : '#7C8A82';

// Couleur du badge de statut de conservation
$couleurs_statut = [
    'Préoccupation mineure' => '#3C9A5F',
    'Quasi menacé'          => '#8FA31E',
    'Vulnérable'            => '#D9A400',
    'En danger'             => '#E0701B',
    'En danger critique'    => '#C62828',
];

// Trois animaux qui vivent dans le même milieu
$voisins = [];
$stmt = mysqli_prepare($db, "SELECT DISTINCT a.id, a.nom
        FROM animaux a
        JOIN animal_milieu am ON am.animal_id = a.id
        WHERE am.milieu_id IN (SELECT milieu_id FROM animal_milieu WHERE animal_id = ?)
          AND a.id <> ?
        ORDER BY RAND() LIMIT 3");
mysqli_stmt_bind_param($stmt, "ii", $id, $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($ligne = mysqli_fetch_assoc($res)) {
    $voisins[] = $ligne;
}
mysqli_stmt_close($stmt);

$favoris = isset($_SESSION["id"]) ? ids_favoris($db, (int) $_SESSION["id"]) : [];
$titre = $animal['nom'] . ' - Faune de Guyane';
require 'entete.php';
?>
<p><a href="index.php">&larr; Tous les animaux</a></p>

<article class="detail" style="--c: <?= htmlspecialchars($couleur) ?>">
    <?php $id_coeur = (int) $animal["id"]; require "vues/coeur.php"; ?>
    <h1><?= htmlspecialchars($animal['nom']) ?></h1>
    <?php if (!empty($animal['nom_scientifique'])) { ?>
        <p class="nom-sci"><?= htmlspecialchars($animal['nom_scientifique']) ?></p>
    <?php } ?>
    <div class="milieux mb-3">
        <?php foreach ($liste as $nom_milieu) { ?>
            <span class="etiquette" style="--c: <?= htmlspecialchars(couleur_milieu($nom_milieu)) ?>"><?= htmlspecialchars($nom_milieu) ?></span>
        <?php } ?>
        <?php if (count($liste) === 0) { ?>
            <span class="etiquette">Milieu non précisé</span>
        <?php } ?>
    </div>

    <?php if (!empty($animal['taille']) || !empty($animal['regime']) || !empty($animal['statut'])) { ?>
        <div class="faits">
            <?php if (!empty($animal['taille'])) { ?>
                <div class="fait"><div class="etiq">Taille</div><div class="val"><?= htmlspecialchars($animal['taille']) ?></div></div>
            <?php } ?>
            <?php if (!empty($animal['regime'])) { ?>
                <div class="fait"><div class="etiq">Régime</div><div class="val"><?= htmlspecialchars($animal['regime']) ?></div></div>
            <?php } ?>
            <?php if (!empty($animal['statut'])) { ?>
                <div class="fait"><div class="etiq">Conservation</div>
                    <div class="val"><span class="statut" style="--c: <?= htmlspecialchars($couleurs_statut[$animal['statut']] ?? '#7C8A82') ?>"><?= htmlspecialchars($animal['statut']) ?></span></div>
                </div>
            <?php } ?>
        </div>
    <?php } ?>

    <p class="description"><?= nl2br(htmlspecialchars($animal['description'] ?? '')) ?></p>

    <?php if (!empty($animal['anecdote'])) { ?>
        <div class="savais-tu">
            <strong>Le savais-tu ?</strong>
            <p class="mb-0"><?= htmlspecialchars($animal['anecdote']) ?></p>
        </div>
    <?php } ?>
</article>

<?php if (count($voisins) > 0) { ?>
    <h2 class="h4 mt-5 mb-3">Dans le même milieu</h2>
    <div class="d-flex flex-wrap gap-2">
        <?php foreach ($voisins as $v) { ?>
            <a class="btn btn-outline-secondary" href="animal.php?id=<?= (int) $v['id'] ?>"><?= htmlspecialchars($v['nom']) ?></a>
        <?php } ?>
    </div>
<?php } ?>
<?php require 'pied.php'; ?>
