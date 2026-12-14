<?php
// Animal du jour. Variable fournie : $db
$du_jour = animal_du_jour($db);
if ($du_jour) { ?>
    <section class="du-jour" style="--c: <?= htmlspecialchars($du_jour['milieu'] !== null ? couleur_milieu($du_jour['milieu']) : '#1F6F4A') ?>">
        <h2>Animal du jour</h2>
        <p class="du-jour-nom"><a href="animal.php?id=<?= (int) $du_jour['id'] ?>"><?= htmlspecialchars($du_jour['nom']) ?></a></p>
        <?php if (!empty($du_jour['nom_scientifique'])) { ?>
            <p class="du-jour-sci"><?= htmlspecialchars($du_jour['nom_scientifique']) ?></p>
        <?php } ?>
        <?php if (!empty($du_jour['description'])) { ?>
            <p class="du-jour-texte"><?= htmlspecialchars(extrait($du_jour['description'], 150)) ?></p>
        <?php } ?>
        <a class="du-jour-lien" href="animal.php?id=<?= (int) $du_jour['id'] ?>">Voir la fiche</a>
    </section>
<?php } ?>
