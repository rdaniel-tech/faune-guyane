<?php
// Petites fonctions partagées par les pages

// Couleur d'un milieu : couleurs choisies pour les milieux connus,
// teinte calculée à partir du nom pour tous les autres
function couleur_milieu($nom) {
    $connues = [
        'forêt'    => '#1F6F4A',
        'mangrove' => '#0F6B6E',
        'rivière'  => '#B9632B',
        'savane'   => '#C79A1E',
    ];
    $cle = strtolower(trim($nom));
    if (isset($connues[$cle])) {
        return $connues[$cle];
    }
    return 'hsl(' . (crc32($cle) % 360) . ' 55% 38%)';
}
