<?php
session_start();
require_once 'db.php';
require_once 'outils.php';

$connecte = isset($_SESSION['id']);

// Les dix meilleurs joueurs : meilleur score, puis moyenne
$classement = [];
$res = mysqli_query($db, "SELECT u.pseudo, MAX(r.score) AS meilleur, COUNT(*) AS parties, ROUND(AVG(r.score), 1) AS moyenne
        FROM resultats_quiz r
        JOIN utilisateurs u ON u.id = r.utilisateur_id
        GROUP BY u.id, u.pseudo
        ORDER BY meilleur DESC, moyenne DESC, parties DESC
        LIMIT 10");
if (!$res) {
    exit("La base de données doit être mise à jour : ouvre install.php une fois.");
}
while ($ligne = mysqli_fetch_assoc($res)) {
    $classement[] = $ligne;
}

// Statistiques personnelles
$moi = null;
$historique = [];
$niveau = null;
if ($connecte) {
    $uid = (int) $_SESSION['id'];
    $stmt = mysqli_prepare($db, "SELECT COUNT(*) AS parties, COALESCE(SUM(score), 0) AS total, COALESCE(MAX(score), 0) AS meilleur
            FROM resultats_quiz WHERE utilisateur_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $uid);
    mysqli_stmt_execute($stmt);
    $moi = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    $niveau = niveau_quiz((int) $moi['total']);

    $stmt = mysqli_prepare($db, "SELECT score, nb_questions, date_quiz FROM resultats_quiz
            WHERE utilisateur_id = ? ORDER BY id DESC LIMIT 8");
    mysqli_stmt_bind_param($stmt, "i", $uid);
    mysqli_stmt_execute($stmt);
    $r = mysqli_stmt_get_result($stmt);
    while ($ligne = mysqli_fetch_assoc($r)) {
        $historique[] = $ligne;
    }
    mysqli_stmt_close($stmt);
}

$titre = 'Classement du quiz - Faune de Guyane';
require 'entete.php';
?>
<h1 class="mb-1">Classement du quiz</h1>
<p class="text-secondary mb-4">Les meilleurs scores sur 5 questions. <a href="quiz.php">Jouer</a></p>

<div class="classement-grille">
    <section>
        <h2 class="h4 mb-3">Les dix meilleurs</h2>
        <?php if (count($classement) === 0) { ?>
            <div class="vide">
                <p class="h5 mb-2">Personne n'a encore joué.</p>
                <p class="mb-0">Termine une partie connecté pour entrer dans le classement.</p>
            </div>
        <?php } else { ?>
            <ol class="podium">
                <?php foreach ($classement as $rang => $j) { ?>
                    <li class="<?= $rang < 3 ? 'haut' : '' ?>">
                        <span class="rang"><?= $rang + 1 ?></span>
                        <span class="pseudo"><?= htmlspecialchars($j['pseudo']) ?></span>
                        <span class="detail"><?= (int) $j['parties'] ?> partie<?= (int) $j['parties'] > 1 ? 's' : '' ?> &middot; moyenne <?= htmlspecialchars($j['moyenne']) ?></span>
                        <strong class="points"><?= (int) $j['meilleur'] ?> / 5</strong>
                    </li>
                <?php } ?>
            </ol>
        <?php } ?>
    </section>

    <aside>
        <?php if (!$connecte) { ?>
            <div class="obs-formulaire">
                <h2 class="h5">Ta progression</h2>
                <p>Connecte-toi pour enregistrer tes scores et gagner des niveaux.</p>
                <a class="btn btn-success" href="connexion.php">Connexion</a>
            </div>
        <?php } else { ?>
            <div class="obs-formulaire">
                <h2 class="h5">Ta progression</h2>
                <p class="niveau-nom"><?= htmlspecialchars($niveau['nom']) ?></p>
                <?php if ($niveau['suivant'] !== null) {
                    $pourcent = (int) round(100 * ((int) $moi['total'] - $niveau['debut']) / ($niveau['suivant'] - $niveau['debut'])); ?>
                    <div class="niveau-barre" role="img" aria-label="<?= $pourcent ?> % vers le niveau suivant"><span style="width: <?= $pourcent ?>%"></span></div>
                    <p class="text-secondary small"><?= (int) $moi['total'] ?> bonnes réponses : encore <?= (int) ($niveau['suivant'] - $moi['total']) ?> pour devenir <?= htmlspecialchars($niveau['nom_suivant']) ?>.</p>
                <?php } else { ?>
                    <p class="text-secondary small"><?= (int) $moi['total'] ?> bonnes réponses : tu as atteint le niveau maximum.</p>
                <?php } ?>
                <p class="mb-0">Meilleur score : <strong><?= (int) $moi['meilleur'] ?> / 5</strong> &middot; <?= (int) $moi['parties'] ?> partie<?= (int) $moi['parties'] > 1 ? 's' : '' ?></p>
            </div>

            <?php if (count($historique) > 0) { ?>
                <div class="obs-formulaire mt-4">
                    <h2 class="h5">Tes dernières parties</h2>
                    <ul class="mes-obs">
                        <?php foreach ($historique as $h) { ?>
                            <li>
                                <span class="text-secondary"><?= htmlspecialchars(implode('/', array_reverse(explode('-', substr($h['date_quiz'], 0, 10))))) ?></span>
                                <strong><?= (int) $h['score'] ?> / <?= (int) $h['nb_questions'] ?></strong>
                            </li>
                        <?php } ?>
                    </ul>
                </div>
            <?php } ?>
        <?php } ?>
    </aside>
</div>
<?php require 'pied.php'; ?>
