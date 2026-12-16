<?php
session_start();
require_once 'db.php';
require_once 'outils.php';

// Recommencer : on efface la partie en cours
if (isset($_GET['recommencer'])) {
    unset($_SESSION['quiz']);
    header('Location: quiz.php');
    exit;
}

// Milieux d'un animal (identifiant => nom)
function milieux_animal($db, $animal_id) {
    $liste = [];
    $stmt = mysqli_prepare($db, "SELECT m.id, m.nom FROM milieux m
            JOIN animal_milieu am ON am.milieu_id = m.id
            WHERE am.animal_id = ? ORDER BY m.nom");
    mysqli_stmt_bind_param($stmt, "i", $animal_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($l = mysqli_fetch_assoc($res)) {
        $liste[(int) $l['id']] = $l['nom'];
    }
    mysqli_stmt_close($stmt);
    return $liste;
}

function nom_animal($db, $animal_id) {
    $stmt = mysqli_prepare($db, "SELECT nom FROM animaux WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $animal_id);
    mysqli_stmt_execute($stmt);
    $ligne = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $ligne ? $ligne['nom'] : '';
}

// Nouvelle partie : 5 animaux tirés au sort parmi ceux qui ont un milieu
if (!isset($_SESSION['quiz'])) {
    $ids = [];
    $res = mysqli_query($db, "SELECT DISTINCT a.id FROM animaux a
            JOIN animal_milieu am ON am.animal_id = a.id ORDER BY RAND() LIMIT 5");
    while ($l = mysqli_fetch_assoc($res)) {
        $ids[] = (int) $l['id'];
    }
    $_SESSION['quiz'] = ['ids' => $ids, 'i' => 0, 'score' => 0, 'dernier' => null];
}

$ids = $_SESSION['quiz']['ids'];
$i = $_SESSION['quiz']['i'];
$nb = count($ids);

// Réponse du joueur
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $i < $nb) {
    $bonnes = milieux_animal($db, $ids[$i]);
    $choix = (int) ($_POST['choix'] ?? 0);
    $ok = isset($bonnes[$choix]);
    if ($ok) {
        $_SESSION['quiz']['score']++;
    }
    $_SESSION['quiz']['dernier'] = [
        'ok' => $ok,
        'nom' => nom_animal($db, $ids[$i]),
        'bonnes' => array_values($bonnes),
    ];
    $_SESSION['quiz']['i']++;
    header('Location: quiz.php');
    exit;
}

$dernier = $_SESSION['quiz']['dernier'];
$_SESSION['quiz']['dernier'] = null;
$score = $_SESSION['quiz']['score'];
if ($nb === 0) {
    // Pas d'animal : on ne garde pas cette partie vide, pour retirer au sort à la prochaine visite
    unset($_SESSION['quiz']);
}

// Fin de partie : on enregistre le score une seule fois (si le joueur est connecté)
$stats_quiz = null;
$niveau = null;
if ($nb > 0 && $i >= $nb && isset($_SESSION['id'])) {
    $uid = (int) $_SESSION['id'];
    if (empty($_SESSION['quiz']['enregistre'])) {
        $stmt = mysqli_prepare($db, "INSERT INTO resultats_quiz (utilisateur_id, score, nb_questions) VALUES (?, ?, ?)");
        if ($stmt) {
            $sc = (int) $score;
            $nq = (int) $nb;
            mysqli_stmt_bind_param($stmt, "iii", $uid, $sc, $nq);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        $_SESSION['quiz']['enregistre'] = true;
    }
    $stmt = mysqli_prepare($db, "SELECT COUNT(*) AS parties, COALESCE(SUM(score), 0) AS total, COALESCE(MAX(score), 0) AS meilleur
            FROM resultats_quiz WHERE utilisateur_id = ?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $uid);
        mysqli_stmt_execute($stmt);
        $stats_quiz = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        $niveau = niveau_quiz((int) $stats_quiz['total']);
    }
}

// Question en cours : une bonne réponse et jusqu'à trois mauvaises, dans le désordre
$options = [];
$animal_nom = '';
if ($i < $nb) {
    $animal_nom = nom_animal($db, $ids[$i]);
    $bonnes = milieux_animal($db, $ids[$i]);
    if (count($bonnes) === 0) {
        // Animal supprimé ou sans milieu : on passe à la question suivante
        $_SESSION['quiz']['i']++;
        header('Location: quiz.php');
        exit;
    }
    $ids_bonnes = array_keys($bonnes);
    $bonne_id = $ids_bonnes[array_rand($ids_bonnes)];
    $options[$bonne_id] = $bonnes[$bonne_id];

    $mauvaises = [];
    $res = mysqli_query($db, "SELECT id, nom FROM milieux");
    while ($l = mysqli_fetch_assoc($res)) {
        if (!isset($bonnes[(int) $l['id']])) {
            $mauvaises[(int) $l['id']] = $l['nom'];
        }
    }
    $cles = array_keys($mauvaises);
    shuffle($cles);
    foreach (array_slice($cles, 0, 3) as $cle) {
        $options[$cle] = $mauvaises[$cle];
    }
    $cles_options = array_keys($options);
    shuffle($cles_options);
}

$titre = 'Quiz - Faune de Guyane';
require 'entete.php';
?>
<div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2 mb-4">
    <h1 class="mb-0">Quiz : devine où il vit</h1>
    <a href="classement.php">Voir le classement</a>
</div>

<?php if ($dernier !== null) { ?>
    <div class="alert <?= $dernier['ok'] ? 'alert-success' : 'alert-danger' ?>">
        <?= $dernier['ok'] ? 'Bravo !' : 'Raté.' ?>
        Le <?= htmlspecialchars($dernier['nom']) ?> vit en : <?= htmlspecialchars(implode(', ', $dernier['bonnes'])) ?>.
    </div>
<?php } ?>

<?php if ($nb === 0) { ?>
    <div class="vide">
        <p class="h5 mb-2">Aucun animal pour le moment : il faut des animaux rattachés à un milieu pour jouer.</p>
        <a href="index.php">Retour à l'accueil</a>
        <?php require 'vues/vide_admin.php'; ?>
    </div>
<?php } elseif ($i >= $nb) { ?>
    <div class="detail" style="--c: #1F6F4A">
        <h2 class="h3">Partie terminée</h2>
        <p class="display-5 titre mb-3"><?= (int) $score ?> / <?= (int) $nb ?></p>
        <?php if ($stats_quiz !== null) { ?>
        <p class="text-secondary mb-3">Niveau : <strong><?= htmlspecialchars($niveau['nom']) ?></strong> &middot; meilleur score : <?= (int) $stats_quiz['meilleur'] ?> / <?= (int) $nb ?> &middot; <?= (int) $stats_quiz['parties'] ?> partie<?= (int) $stats_quiz['parties'] > 1 ? 's' : '' ?></p>
        <?php } else { ?>
        <p class="text-secondary mb-3"><a href="connexion.php">Connecte-toi</a> pour enregistrer tes scores et entrer dans le classement.</p>
        <?php } ?>
        <a class="btn btn-primary" href="quiz.php?recommencer=1">Rejouer</a>
        <a class="btn btn-outline-secondary" href="classement.php">Classement</a>
        <a class="btn btn-outline-secondary" href="index.php">Retour aux animaux</a>
    </div>
<?php } else { ?>
    <p class="text-secondary">Question <?= (int) ($i + 1) ?> sur <?= (int) $nb ?> &middot; Score : <?= (int) $score ?></p>
    <h2 class="h3 mb-4">Dans quel milieu vit le <?= htmlspecialchars($animal_nom) ?> ?</h2>
    <form method="post" class="quiz-options">
        <?php foreach ($cles_options as $mid) { ?>
            <button type="submit" name="choix" value="<?= (int) $mid ?>" class="quiz-option"
                    style="--c: <?= htmlspecialchars(couleur_milieu($options[$mid])) ?>">
                <?= htmlspecialchars($options[$mid]) ?>
            </button>
        <?php } ?>
    </form>
<?php } ?>
<?php require 'pied.php'; ?>
