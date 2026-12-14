<?php
// Cartes de présentation des milieux sur l'accueil. Variable fournie : $db
$cartes_milieux = [];
$res = mysqli_query($db, "SELECT m.id, m.nom, m.description, COUNT(am.animal_id) AS nb
        FROM milieux m
        LEFT JOIN animal_milieu am ON am.milieu_id = m.id
        GROUP BY m.id, m.nom, m.description
        ORDER BY m.nom");
if ($res) {
    while ($ligne = mysqli_fetch_assoc($res)) {
        $cartes_milieux[] = $ligne;
    }
}
if (count($cartes_milieux) > 0) { ?>
    <section class="milieux-cartes" aria-label="Les milieux de Guyane">
        <h2>Explorer les milieux</h2>
        <p class="carte-lien"><a href="carte.php">Voir la carte interactive</a></p>
        <div class="milieux-grille">
            <?php foreach ($cartes_milieux as $m) { ?>
                <a class="milieu-carte" style="--c: <?= htmlspecialchars(couleur_milieu($m['nom'])) ?>" href="milieu.php?id=<?= (int) $m['id'] ?>">
                    <strong><?= htmlspecialchars($m['nom']) ?></strong>
                    <?php if (!empty($m['description'])) { ?>
                        <span><?= htmlspecialchars(extrait($m['description'], 95)) ?></span>
                    <?php } ?>
                    <small><?= (int) $m['nb'] ?> <?= (int) $m['nb'] > 1 ? 'animaux' : 'animal' ?></small>
                </a>
            <?php } ?>
        </div>
    </section>
<?php } ?>
