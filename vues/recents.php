<?php
// Bandeau « Récemment consultés ». Variable fournie : $db (connexion)
$recents = animaux_recents($db);
if (count($recents) > 0) { ?>
    <section class="recents" aria-label="Animaux récemment consultés">
        <div class="recents-tete">
            <h2>Récemment consultés</h2>
            <form method="post" action="effacer_recents.php">
                <button type="submit" class="lien-discret">Effacer l'historique</button>
            </form>
        </div>
        <div class="recents-liste">
            <?php foreach ($recents as $r) { ?>
                <a class="recent" style="--c: <?= htmlspecialchars($r['milieu'] !== null ? couleur_milieu($r['milieu']) : '#7C8A82') ?>"
                   href="animal.php?id=<?= (int) $r['id'] ?>"><?= htmlspecialchars($r['nom']) ?></a>
            <?php } ?>
        </div>
    </section>
<?php } ?>
