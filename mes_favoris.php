<?php
session_start();
require_once 'db.php';
require_once 'outils.php';

// Page réservée aux utilisateurs connectés
if (!isset($_SESSION['id'])) {
    header('Location: connexion.php');
    exit;
}
$utilisateur = (int) $_SESSION['id'];
$favoris = ids_favoris($db, $utilisateur);

$animaux = [];
$stmt = mysqli_prepare($db, "SELECT a.id, a.nom, a.description,
        GROUP_CONCAT(m.nom ORDER BY m.nom SEPARATOR '||') AS milieux
        FROM favoris f
        JOIN animaux a ON a.id = f.animal_id
        LEFT JOIN animal_milieu am ON am.animal_id = a.id
        LEFT JOIN milieux m ON m.id = am.milieu_id
        WHERE f.utilisateur_id = ?
        GROUP BY a.id
        ORDER BY a.nom");
mysqli_stmt_bind_param($stmt, "i", $utilisateur);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($ligne = mysqli_fetch_assoc($res)) {
    $animaux[] = $ligne;
}
mysqli_stmt_close($stmt);

$titre = 'Mes favoris';
require 'entete.php';
?>
<h1 class="mb-4">Mes favoris</h1>

<?php if (count($animaux) === 0) { ?>
    <div class="vide">
        <p class="h5 mb-2">Tu n'as pas encore de favori.</p>
        <a href="index.php">Découvrir les animaux</a>
    </div>
<?php } else { ?>
    <div class="fiches">
        <?php foreach ($animaux as $a) {
            $liste = $a['milieux'] !== null && $a['milieux'] !== '' ? explode('||', $a['milieux']) : [];
            $couleur = count($liste) > 0 ? couleur_milieu($liste[0]) : '#7C8A82';
        ?>
            <article class="fiche" style="--c: <?= htmlspecialchars($couleur) ?>">
                <?php $id_coeur = (int) $a['id']; require 'vues/coeur.php'; ?>
                <h2><a class="lien-fiche stretched-link" href="animal.php?id=<?= (int) $a['id'] ?>"><?= htmlspecialchars($a['nom']) ?></a></h2>
                <p><?= htmlspecialchars($a['description'] ?? '') ?></p>
                <div class="milieux">
                    <?php foreach ($liste as $nom_milieu) { ?>
                        <span class="etiquette" style="--c: <?= htmlspecialchars(couleur_milieu($nom_milieu)) ?>"><?= htmlspecialchars($nom_milieu) ?></span>
                    <?php } ?>
                </div>
            </article>
        <?php } ?>
    </div>
<?php } ?>
<?php require 'pied.php'; ?>
