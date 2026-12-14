<?php
// Mini-carte d'une fiche animal. Variables : $liste (noms des milieux de l'animal), $obs_animal (observations avec leur commune)
$g = geometrie_carte();
$mini = true;
$etiquettes = false;
$actifs = $liste;
$ids_zones = [];
$positions = communes_guyane();
$vues = [];
foreach ($obs_animal as $o) {
    if (isset($positions[$o['commune']])) {
        $vues[$o['commune']] = $positions[$o['commune']];
    }
}
?>
<aside class="identite mini-carte" aria-label="Où vit cet animal">
    <h2>Où vit-il ?</h2>
    <figure class="carte-svg mini">
        <svg viewBox="-30 -50 450 530" role="img" aria-label="Carte schématique de la Guyane : zones où vit l'animal">
            <?php require 'vues/carte_zones.php'; ?>
            <?php foreach ($vues as $nom_commune => $pos) {
                $xy = projeter_guyane($pos[0], $pos[1]); ?>
                <circle class="point-vu" cx="<?= $xy[0] ?>" cy="<?= $xy[1] ?>" r="7"><title><?= htmlspecialchars($nom_commune) ?></title></circle>
            <?php } ?>
        </svg>
        <figcaption>
            <?php if (count($liste) > 0) { ?>
                En couleur : <?= htmlspecialchars(implode(', ', $liste)) ?>.
            <?php } else { ?>
                Milieu non précisé.
            <?php } ?>
            <?php if (count($vues) > 0) { ?>Les points jaunes sont des communes où il a été observé.<?php } ?>
            Carte schématique.
        </figcaption>
    </figure>
    <p class="mb-0"><a href="carte.php">Ouvrir la carte interactive</a></p>
</aside>
