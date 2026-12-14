<?php
// Liste d'observations. Variable fournie : $liste_obs (id, commune, date_observation, commentaire, animal_id, nom, pseudo)
foreach ($liste_obs as $o) {
    $jm = jour_mois($o['date_observation']); ?>
    <article class="obs">
        <div class="obs-date" aria-hidden="true">
            <span class="jour"><?= htmlspecialchars((string) $jm[0]) ?></span>
            <span class="mois"><?= htmlspecialchars($jm[1]) ?></span>
        </div>
        <div class="obs-corps">
            <h3><a href="animal.php?id=<?= (int) $o['animal_id'] ?>"><?= htmlspecialchars($o['nom']) ?></a>
                <small>à <a href="observations.php?commune=<?= rawurlencode($o['commune']) ?>"><?= htmlspecialchars($o['commune']) ?></a></small></h3>
            <?php if (!empty($o['commentaire'])) { ?>
                <p class="obs-texte"><?= htmlspecialchars($o['commentaire']) ?></p>
            <?php } ?>
            <p class="obs-meta">Observé le <?= htmlspecialchars(implode('/', array_reverse(explode('-', substr($o['date_observation'], 0, 10))))) ?> par <?= htmlspecialchars($o['pseudo']) ?></p>
        </div>
    </article>
<?php } ?>
