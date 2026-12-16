<?php
session_start();
require_once 'db.php';
require_once 'outils.php';

$id = (int) ($_GET['id'] ?? 0);

$stmt = mysqli_prepare($db, "SELECT id, nom, description, fait_cle FROM milieux WHERE id = ?");
if (!$stmt) {
    exit("La base de données doit être mise à jour : ouvre install.php une fois.");
}
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$milieu = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$milieu) {
    http_response_code(404);
    $titre = 'Milieu introuvable';
    require 'entete.php';
    echo '<h1>Milieu introuvable</h1><p><a href="index.php">Retour à la liste des animaux</a></p>';
    require 'pied.php';
    exit;
}

// Les animaux qui vivent dans ce milieu
$animaux = [];
$stmt = mysqli_prepare($db, "SELECT a.id, a.nom, a.nom_scientifique
        FROM animaux a
        JOIN animal_milieu am ON am.animal_id = a.id
        WHERE am.milieu_id = ?
        ORDER BY a.nom");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($ligne = mysqli_fetch_assoc($res)) {
    $animaux[] = $ligne;
}
mysqli_stmt_close($stmt);

// Les autres milieux
$autres = [];
$stmt = mysqli_prepare($db, "SELECT id, nom FROM milieux WHERE id <> ? ORDER BY nom");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($ligne = mysqli_fetch_assoc($res)) {
    $autres[] = $ligne;
}
mysqli_stmt_close($stmt);

$couleur = couleur_milieu($milieu['nom']);
$paragraphes = [];
if (!empty($milieu['description'])) {
    foreach (preg_split('/\R{2,}/', trim($milieu['description'])) as $p) {
        if (trim($p) !== '') {
            $paragraphes[] = trim($p);
        }
    }
}

$titre = $milieu['nom'] . ' - Faune de Guyane';
$pleine_largeur = true;
require 'entete.php';
?>
<header class="fiche-hero" style="--c: <?= htmlspecialchars($couleur) ?>">
    <div class="container">
        <nav class="fil" aria-label="Fil d'Ariane">
            <a href="index.php">Accueil</a>
            <span aria-hidden="true">/</span>
            <a href="index.php?milieu=<?= (int) $milieu['id'] ?>">Animaux de ce milieu</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page"><?= htmlspecialchars($milieu['nom']) ?></span>
        </nav>
        <h1><?= htmlspecialchars($milieu['nom']) ?></h1>
        <p class="page-chapo"><?= count($animaux) ?> <?= count($animaux) > 1 ? 'animaux' : 'animal' ?> de ce catalogue y vi<?= count($animaux) > 1 ? 'vent' : 't' ?>.</p>
    </div>
</header>

<main class="container milieu-corps" style="--c: <?= htmlspecialchars($couleur) ?>">
    <?php if (count($paragraphes) === 0) { ?>
        <p class="text-secondary">Ce milieu n'a pas encore de présentation.</p>
    <?php } else { ?>
        <div class="milieu-texte">
            <?php foreach ($paragraphes as $p) { ?>
                <p><?= nl2br(htmlspecialchars($p)) ?></p>
            <?php } ?>
        </div>
    <?php } ?>

    <?php if (!empty($milieu['fait_cle'])) { ?>
        <aside class="fait-cle">
            <h2>À retenir</h2>
            <p><?= htmlspecialchars($milieu['fait_cle']) ?></p>
        </aside>
    <?php } ?>
</main>

<section class="container voisins" style="--c: <?= htmlspecialchars($couleur) ?>">
    <h2>Les animaux de ce milieu</h2>
    <?php if (count($animaux) === 0) { ?>
        <p class="text-secondary">Aucun animal n'est encore associé à ce milieu.</p>
        <?php require 'vues/vide_admin.php'; ?>
    <?php } else { ?>
        <div class="voisins-liste">
            <?php foreach ($animaux as $a) { ?>
                <a class="voisin" href="animal.php?id=<?= (int) $a['id'] ?>">
                    <strong><?= htmlspecialchars($a['nom']) ?></strong>
                    <?php if (!empty($a['nom_scientifique'])) { ?>
                        <em><?= htmlspecialchars($a['nom_scientifique']) ?></em>
                    <?php } ?>
                </a>
            <?php } ?>
        </div>
    <?php } ?>

    <?php if (count($autres) > 0) { ?>
        <h2 class="mt-5">Les autres milieux</h2>
        <div class="d-flex flex-wrap gap-2">
            <?php foreach ($autres as $o) { ?>
                <a class="btn btn-outline-secondary" href="milieu.php?id=<?= (int) $o['id'] ?>"><?= htmlspecialchars($o['nom']) ?></a>
            <?php } ?>
        </div>
    <?php } ?>
</section>
<?php require 'pied.php'; ?>
