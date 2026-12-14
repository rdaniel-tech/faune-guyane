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

// ---- Animaux récemment consultés (cookie « recents » : identifiants séparés par des virgules) ----

// Lit le cookie et ne garde que des identifiants valides (jamais confiance au cookie)
function ids_recents() {
    $brut = $_COOKIE['recents'] ?? '';
    if (!is_string($brut)) {
        return [];
    }
    $ids = [];
    foreach (explode(',', $brut) as $morceau) {
        if (ctype_digit($morceau) && (int) $morceau > 0 && !in_array((int) $morceau, $ids, true)) {
            $ids[] = (int) $morceau;
        }
    }
    return array_slice($ids, 0, 5);
}

// Met l'animal en tête de la liste et réécrit le cookie (30 jours). À appeler avant tout affichage.
function memoriser_recent($id) {
    $ids = array_values(array_diff(ids_recents(), [$id]));
    array_unshift($ids, $id);
    $valeur = implode(',', array_slice($ids, 0, 5));
    setcookie('recents', $valeur, [
        'expires'  => time() + 30 * 24 * 3600,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE['recents'] = $valeur;
}

// Les animaux du cookie (id, nom, premier milieu), dans l'ordre du plus récent au plus ancien
function animaux_recents($db) {
    $ids = ids_recents();
    if (count($ids) === 0) {
        return [];
    }
    $marques = implode(',', array_fill(0, count($ids), '?'));
    $stmt = mysqli_prepare($db, "SELECT a.id, a.nom,
            (SELECT m.nom FROM animal_milieu am JOIN milieux m ON m.id = am.milieu_id
              WHERE am.animal_id = a.id ORDER BY m.nom LIMIT 1) AS milieu
            FROM animaux a WHERE a.id IN ($marques)");
    mysqli_stmt_bind_param($stmt, str_repeat('i', count($ids)), ...$ids);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $par_id = [];
    while ($ligne = mysqli_fetch_assoc($res)) {
        $par_id[(int) $ligne['id']] = $ligne;
    }
    mysqli_stmt_close($stmt);
    $resultat = [];
    foreach ($ids as $id) {
        if (isset($par_id[$id])) {
            $resultat[] = $par_id[$id];
        }
    }
    return $resultat;
}

// Couleur du badge de statut de conservation
function couleur_statut($statut) {
    $couleurs = [
        'Préoccupation mineure' => '#3C9A5F',
        'Quasi menacé'          => '#8FA31E',
        'Vulnérable'            => '#D9A400',
        'En danger'             => '#E0701B',
        'En danger critique'    => '#C62828',
    ];
    return $couleurs[$statut] ?? '#7C8A82';
}

// ---- Carnet d'observations, niveaux du quiz, animal du jour ----

// Lit un champ texte envoyé par un formulaire ou une adresse (jamais un tableau)
function texte_envoye($source, $cle) {
    return isset($source[$cle]) && is_string($source[$cle]) ? trim($source[$cle]) : '';
}

// Les 22 communes de Guyane : nom => [latitude, longitude] (positions approximatives pour la carte schématique)
function communes_guyane() {
    return [
        'Apatou' => [5.16, -54.35],
        'Awala-Yalimapo' => [5.74, -53.92],
        'Camopi' => [3.17, -52.32],
        'Cayenne' => [4.94, -52.33],
        'Grand-Santi' => [4.25, -54.40],
        'Iracoubo' => [5.48, -53.20],
        'Kourou' => [5.16, -52.65],
        'Macouria' => [4.98, -52.45],
        'Mana' => [5.66, -53.78],
        'Maripasoula' => [3.64, -54.06],
        'Matoury' => [4.83, -52.33],
        'Montsinéry-Tonnegrande' => [4.82, -52.47],
        'Ouanary' => [4.20, -51.80],
        'Papaïchton' => [3.80, -54.17],
        'Régina' => [4.32, -52.13],
        'Rémire-Montjoly' => [4.92, -52.27],
        'Roura' => [4.55, -52.33],
        'Saint-Élie' => [4.82, -53.28],
        'Saint-Georges' => [3.89, -51.80],
        'Saint-Laurent-du-Maroni' => [5.50, -54.05],
        'Saül' => [3.62, -53.20],
        'Sinnamary' => [5.38, -52.96],
    ];
}

// Contour très simplifié de la Guyane : liste de [latitude, longitude]
function contour_guyane() {
    return [
        [5.78, -53.98], [5.76, -53.70], [5.64, -53.40], [5.50, -53.10], [5.30, -52.80],
        [5.20, -52.55], [5.00, -52.28], [4.88, -52.05], [4.65, -51.90], [4.30, -51.62],
        [4.05, -51.68], [3.89, -51.78], [3.60, -51.98], [3.30, -52.18], [3.17, -52.25],
        [2.80, -52.50], [2.35, -52.85], [2.20, -53.20], [2.18, -53.70], [2.22, -54.10],
        [2.30, -54.45], [2.34, -54.60], [2.90, -54.45], [3.20, -54.20], [3.64, -54.08],
        [3.80, -54.20], [4.25, -54.43], [4.70, -54.48], [5.16, -54.40], [5.50, -54.08],
    ];
}

// Position d'un point sur la carte (viewBox 380 x 456)
function projeter_guyane($latitude, $longitude) {
    return [round(($longitude + 54.8) * 118, 1), round((5.95 - $latitude) * 118, 1)];
}

// "2026-11-18" => [18, "nov."]
function jour_mois($date) {
    $mois = ['', 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    $morceaux = explode('-', substr((string) $date, 0, 10));
    if (count($morceaux) !== 3) {
        return ['', ''];
    }
    return [(int) $morceaux[2], $mois[(int) $morceaux[1]] ?? ''];
}

// Niveau du joueur d'après son nombre total de bonnes réponses au quiz
function niveau_quiz($bonnes) {
    $niveaux = [[0, 'Apprenti'], [10, 'Explorateur'], [30, 'Naturaliste'], [60, 'Expert de la forêt']];
    $courant = $niveaux[0];
    $suivant = null;
    foreach ($niveaux as $i => $n) {
        if ($bonnes >= $n[0]) {
            $courant = $n;
            $suivant = $niveaux[$i + 1] ?? null;
        }
    }
    return [
        'nom' => $courant[1],
        'debut' => $courant[0],
        'suivant' => $suivant ? $suivant[0] : null,
        'nom_suivant' => $suivant ? $suivant[1] : null,
    ];
}

// Texte raccourci à $max caractères
function extrait($texte, $max) {
    $texte = trim((string) $texte);
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($texte, 0, $max, '…', 'UTF-8');
    }
    return strlen($texte) > $max ? substr($texte, 0, $max - 1) . '…' : $texte;
}

// L'animal du jour : le même pour tout le monde pendant une journée
function animal_du_jour($db) {
    $res = mysqli_query($db, "SELECT COUNT(*) AS n FROM animaux");
    $n = $res ? (int) mysqli_fetch_assoc($res)['n'] : 0;
    if ($n === 0) {
        return null;
    }
    $position = (int) (abs(crc32(date('Y-m-d'))) % $n);
    $stmt = mysqli_prepare($db, "SELECT a.id, a.nom, a.nom_scientifique, a.description,
            (SELECT m.nom FROM animal_milieu am JOIN milieux m ON m.id = am.milieu_id
              WHERE am.animal_id = a.id ORDER BY m.nom LIMIT 1) AS milieu
            FROM animaux a ORDER BY a.id LIMIT 1 OFFSET ?");
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, "i", $position);
    mysqli_stmt_execute($stmt);
    $ligne = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $ligne ?: null;
}

// ---- Carte interactive de la Guyane ----

// Transforme une liste de points [x, y] en texte pour un dessin SVG
function points_svg($points) {
    $morceaux = [];
    foreach ($points as $p) {
        $morceaux[] = round($p[0], 1) . ',' . round($p[1], 1);
    }
    return implode(' ', $morceaux);
}

// Décale un point de la côte vers l'intérieur des terres
function decalage_interieur($cote, $i, $distance) {
    $n = count($cote);
    $avant = $cote[max($i - 1, 0)];
    $apres = $cote[min($i + 1, $n - 1)];
    $tx = $apres[0] - $avant[0];
    $ty = $apres[1] - $avant[1];
    $longueur = sqrt($tx * $tx + $ty * $ty);
    if ($longueur == 0) {
        $longueur = 1;
    }
    $nx = -$ty / $longueur;
    $ny = $tx / $longueur;
    $centre = projeter_guyane(4.0, -53.3);
    if (($centre[0] - $cote[$i][0]) * $nx + ($centre[1] - $cote[$i][1]) * $ny < 0) {
        $nx = -$nx;
        $ny = -$ny;
    }
    return [$cote[$i][0] + $nx * $distance, $cote[$i][1] + $ny * $distance];
}

// Les formes de la carte (schématiques) : forêt, savane, mangrove, littoral, rivières
function geometrie_carte() {
    $contour = [];
    foreach (contour_guyane() as $p) {
        $contour[] = projeter_guyane($p[0], $p[1]);
    }
    // La côte atlantique : du Maroni (point 0) à l'Oyapock (point 9)
    $cote = array_slice($contour, 0, 10);

    $mangrove = $cote;
    for ($i = 9; $i >= 0; $i--) {
        $mangrove[] = decalage_interieur($cote, $i, 12);
    }

    // Savanes littorales : entre Cayenne et Organabo, derrière la mangrove
    $savane = [];
    for ($i = 2; $i <= 6; $i++) {
        $savane[] = decalage_interieur($cote, $i, 13);
    }
    for ($i = 6; $i >= 2; $i--) {
        $savane[] = decalage_interieur($cote, $i, 38);
    }

    $mer = array_merge([[-30, 34]], $cote, [[420, 150], [420, -50], [-30, -50]]);

    // Les deux fleuves-frontières (tracé approché) : le Maroni à l'ouest, l'Oyapock à l'est
    $maroni = array_merge(array_slice($contour, 21, 9), [$contour[0]]);
    $oyapock = array_slice($contour, 9, 7);
    $rivieres = [points_svg($maroni), points_svg($oyapock)];

    return [
        'mer' => points_svg($mer),
        'foret' => points_svg($contour),
        'savane' => points_svg($savane),
        'mangrove' => points_svg($mangrove),
        'littoral' => points_svg($cote),
        'rivieres' => $rivieres,
    ];
}
