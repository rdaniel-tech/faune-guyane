<?php
// Dessin des zones de la carte (à placer dans un <svg viewBox="-30 -50 450 530">).
// Variables : $g (geometrie_carte()), $mini (vrai : carte non interactive), $actifs (noms de milieux en couleur, mode mini),
//             $ids_zones (nom du milieu => id, mode interactif), $etiquettes (vrai : afficher les noms)
$zones = [
    'Forêt' => ['polygon', [$g['foret']], 'foret'],
    'Savane' => ['polygon', [$g['savane']], 'savane'],
    'Mangrove' => ['polygon', [$g['mangrove']], 'mangrove'],
    'Littoral' => ['polyline', [$g['littoral']], 'littoral'],
    'Rivière' => ['polyline', $g['rivieres'], 'riviere'],
];
?>
<rect class="voisin-terre" x="-30" y="-50" width="450" height="530" data-fond="1"/>
<polygon class="mer" points="<?= $g['mer'] ?>" data-fond="1"/>
<?php if ($etiquettes) { ?>
    <text class="nom-voisin" x="-27" y="300">SURINAME</text>
    <text class="nom-voisin" x="338" y="350">BRÉSIL</text>
    <text class="nom-voisin" x="195" y="-12" text-anchor="middle">OCÉAN ATLANTIQUE</text>
<?php } ?>
<?php foreach ($zones as $nom => $zone) {
    $forme = $zone[0];
    $trace = $zone[1];
    $id = $ids_zones[$nom] ?? 0;
    $couleur = couleur_milieu($nom);
    if ($mini) {
        $classe = in_array($nom, $actifs, true) ? 'actif' : 'inactif';
    } elseif ($id === 0) {
        $classe = 'inactif';
    } else {
        $classe = '';
    }
    $balise = (!$mini && $id > 0) ? 'a' : 'g';
    $lien = $balise === 'a' ? ' data-cle="m' . (int) $id . '" href="milieu.php?id=' . (int) $id . '"' : '';
    ?>
    <<?= $balise ?> class="zone zone-<?= $forme === 'polygon' ? 'surface' : 'trait' ?> zone-<?= $zone[2] ?> <?= $classe ?>" style="--c: <?= htmlspecialchars($couleur) ?>"<?= $lien ?>>
        <title><?= htmlspecialchars($nom) ?></title>
        <?php foreach ($trace as $points) { ?>
            <<?= $forme ?> class="forme" points="<?= $points ?>"/>
            <?php if ($forme === 'polyline') { ?>
                <polyline class="zone-hit" points="<?= $points ?>"/>
            <?php } ?>
        <?php } ?>
    </<?= $balise ?>>
<?php } ?>
<?php if ($etiquettes) { ?>
    <text class="nom-zone" x="170" y="335" text-anchor="middle">Forêt amazonienne</text>
    <text class="nom-fleuve" x="52" y="215">Maroni</text>
    <text class="nom-fleuve" x="322" y="268" text-anchor="end">Oyapock</text>
<?php } ?>
