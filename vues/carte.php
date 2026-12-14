<?php
// Carte schématique de la Guyane (SVG dessiné à la main, sans bibliothèque).
// Variables fournies : $communes (nom => [lat, lon]), $comptes (commune => nombre d'observations), $filtre_commune
$points = [];
foreach (contour_guyane() as $p) {
    $xy = projeter_guyane($p[0], $p[1]);
    $points[] = $xy[0] . ',' . $xy[1];
}
?>
<figure class="carte-guyane">
    <svg viewBox="0 0 380 456" role="img" aria-label="Carte schématique de la Guyane avec le nombre d'observations par commune">
        <polygon class="terre" points="<?= implode(' ', $points) ?>"/>
        <?php foreach ($communes as $nom => $pos) {
            $xy = projeter_guyane($pos[0], $pos[1]);
            $n = (int) ($comptes[$nom] ?? 0);
            $rayon = $n > 0 ? 7 + min($n, 8) : 3.5;
            $classe = 'point' . ($n > 0 ? ' actif' : '') . ($nom === $filtre_commune ? ' choisi' : '');
        ?>
            <a href="observations.php?commune=<?= rawurlencode($nom) ?>">
                <circle class="<?= $classe ?>" cx="<?= $xy[0] ?>" cy="<?= $xy[1] ?>" r="<?= $rayon ?>"/>
                <?php if ($n > 0) { ?>
                    <text x="<?= $xy[0] ?>" y="<?= $xy[1] + 3.5 ?>" text-anchor="middle"><?= $n ?></text>
                <?php } ?>
                <title><?= htmlspecialchars($nom) ?> : <?= $n ?> observation<?= $n > 1 ? 's' : '' ?></title>
            </a>
        <?php } ?>
    </svg>
    <figcaption>Carte schématique, positions approximatives. Clique sur une commune pour filtrer.</figcaption>
</figure>
