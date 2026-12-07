<?php
session_start();
require_once 'config.php';
mysqli_report(MYSQLI_REPORT_OFF);

$db = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$db) {
    die("Le site est momentanément indisponible.");
}
mysqli_set_charset($db, 'utf8mb4');

// JOIN sur la table many-to-many : on regroupe les milieux de chaque animal
$sql = "SELECT a.id, a.nom, a.description,
               GROUP_CONCAT(m.nom ORDER BY m.nom SEPARATOR ', ') AS milieux
        FROM animaux a
        LEFT JOIN animal_milieu am ON am.animal_id = a.id
        LEFT JOIN milieux m ON m.id = am.milieu_id
        GROUP BY a.id
        ORDER BY a.nom";
$resultat = mysqli_query($db, $sql);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Faune de Guyane</title>
</head>
<body>
    <h1>Faune de Guyane</h1>
    <?php include "nav.php"; ?>

    <?php while ($animal = mysqli_fetch_assoc($resultat)) { ?>
        <article>
            <h2><?= htmlspecialchars($animal['nom']) ?></h2>
            <p><?= htmlspecialchars($animal['description']) ?></p>
            <p>Milieux : <?= htmlspecialchars($animal['milieux'] ?? 'aucun') ?></p>
        </article>
    <?php } ?>
</body>
</html>
