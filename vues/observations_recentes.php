<?php
// Bandeau des dernières observations sur l'accueil. Variable fournie : $db
$liste_obs = [];
$res = mysqli_query($db, "SELECT o.id, o.commune, o.date_observation, o.commentaire, a.id AS animal_id, a.nom, u.pseudo
        FROM observations o
        JOIN animaux a ON a.id = o.animal_id
        JOIN utilisateurs u ON u.id = o.utilisateur_id
        WHERE o.statut = 'validee'
        ORDER BY o.date_observation DESC, o.id DESC LIMIT 3");
if ($res) {
    while ($ligne = mysqli_fetch_assoc($res)) {
        $liste_obs[] = $ligne;
    }
} ?>
<section class="obs-accueil">
    <div class="obs-accueil-tete">
        <h2>Dernières observations</h2>
        <a href="observations.php">Voir le carnet</a>
    </div>
    <?php if (count($liste_obs) > 0) { ?>
        <div class="obs-liste"><?php require "vues/liste_observations.php"; ?></div>
    <?php } else { ?>
        <p class="text-secondary">Aucune observation pour le moment. Sois le premier à en partager une.</p>
    <?php } ?>
    <a class="btn btn-success" href="observations.php#formulaire">J'ai observé un animal</a>
</section>
