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

// Identifiants des animaux mis en favori par un utilisateur
function ids_favoris($db, $utilisateur) {
    $ids = [];
    $stmt = mysqli_prepare($db, "SELECT animal_id FROM favoris WHERE utilisateur_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $utilisateur);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($ligne = mysqli_fetch_assoc($res)) {
        $ids[] = (int) $ligne['animal_id'];
    }
    mysqli_stmt_close($stmt);
    return $ids;
}
