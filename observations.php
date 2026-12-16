<?php
session_start();
require_once 'db.php';
require_once 'outils.php';

$communes = communes_guyane();
$connecte = isset($_SESSION['id']);
$utilisateur = $connecte ? (int) $_SESSION['id'] : 0;

$erreurs = [];
$animal_form = (int) ($_GET['animal'] ?? 0);
$commune_form = '';
$date_form = date('Y-m-d');
$commentaire_form = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$connecte) {
        header('Location: connexion.php');
        exit;
    }
    $action = texte_envoye($_POST, 'action');

    if ($action === 'supprimer') {
        // On ne peut supprimer que ses propres observations
        $obs = (int) ($_POST['id'] ?? 0);
        $stmt = mysqli_prepare($db, "DELETE FROM observations WHERE id = ? AND utilisateur_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $obs, $utilisateur);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        header('Location: observations.php');
        exit;
    }

    if ($action === 'ajouter') {
        $animal_form = (int) ($_POST['animal_id'] ?? 0);
        $commune_form = texte_envoye($_POST, 'commune');
        $date_form = texte_envoye($_POST, 'date_observation');
        $commentaire_form = texte_envoye($_POST, 'commentaire');

        $stmt = mysqli_prepare($db, "SELECT id FROM animaux WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $animal_form);
        mysqli_stmt_execute($stmt);
        $existe = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        if (!$existe) {
            $erreurs[] = "Choisis un animal dans la liste.";
        }
        if (!isset($communes[$commune_form])) {
            $erreurs[] = "Choisis une commune dans la liste.";
        }
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date_form, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            $erreurs[] = "La date n'est pas valide.";
        } elseif ($date_form > date('Y-m-d')) {
            $erreurs[] = "La date ne peut pas être dans le futur.";
        } elseif ($date_form < '2000-01-01') {
            $erreurs[] = "La date est trop ancienne.";
        }
        if (strlen($commentaire_form) > 500) {
            $erreurs[] = "Le commentaire est trop long (500 caractères maximum).";
        }

        if (count($erreurs) === 0) {
            $stmt = mysqli_prepare($db, "INSERT INTO observations (utilisateur_id, animal_id, commune, date_observation, commentaire, statut)
                    VALUES (?, ?, ?, ?, NULLIF(?, ''), 'attente')");
            mysqli_stmt_bind_param($stmt, "iisss", $utilisateur, $animal_form, $commune_form, $date_form, $commentaire_form);
            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            if ($ok) {
                $_SESSION['flash_obs'] = "Merci ! Ton observation sera visible dès qu'elle aura été validée.";
                header('Location: observations.php');
                exit;
            }
            $erreurs[] = "L'enregistrement a échoué.";
        }
    }
}

$flash = $_SESSION['flash_obs'] ?? '';
unset($_SESSION['flash_obs']);

// Filtres de la liste (adresse : ?animal=3&commune=Kourou)
$filtre_animal = (int) ($_GET['animal'] ?? 0);
$c = texte_envoye($_GET, 'commune');
$filtre_commune = isset($communes[$c]) ? $c : '';

$conditions = ["o.statut = 'validee'"];
$types = '';
$valeurs = [];
if ($filtre_animal > 0) {
    $conditions[] = "o.animal_id = ?";
    $types .= 'i';
    $valeurs[] = $filtre_animal;
}
if ($filtre_commune !== '') {
    $conditions[] = "o.commune = ?";
    $types .= 's';
    $valeurs[] = $filtre_commune;
}
$liste_obs = [];
$stmt = mysqli_prepare($db, "SELECT o.id, o.commune, o.date_observation, o.commentaire, a.id AS animal_id, a.nom, u.pseudo
        FROM observations o
        JOIN animaux a ON a.id = o.animal_id
        JOIN utilisateurs u ON u.id = o.utilisateur_id
        WHERE " . implode(' AND ', $conditions) . "
        ORDER BY o.date_observation DESC, o.id DESC LIMIT 30");
if (!$stmt) {
    exit("La base de données doit être mise à jour : ouvre install.php une fois.");
}
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$valeurs);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($ligne = mysqli_fetch_assoc($res)) {
    $liste_obs[] = $ligne;
}
mysqli_stmt_close($stmt);

// Nombre d'observations validées par commune (pour la carte)
$comptes = [];
$res = mysqli_query($db, "SELECT commune, COUNT(*) AS n FROM observations WHERE statut = 'validee' GROUP BY commune");
while ($ligne = mysqli_fetch_assoc($res)) {
    $comptes[$ligne['commune']] = (int) $ligne['n'];
}

// Animaux proposés dans le formulaire
$animaux = [];
$res = mysqli_query($db, "SELECT id, nom FROM animaux ORDER BY nom");
while ($ligne = mysqli_fetch_assoc($res)) {
    $animaux[] = $ligne;
}

// Mes observations (avec leur état de validation)
$mes_obs = [];
if ($connecte) {
    $stmt = mysqli_prepare($db, "SELECT o.id, o.commune, o.date_observation, o.statut, a.nom
            FROM observations o JOIN animaux a ON a.id = o.animal_id
            WHERE o.utilisateur_id = ? ORDER BY o.id DESC LIMIT 20");
    mysqli_stmt_bind_param($stmt, "i", $utilisateur);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($ligne = mysqli_fetch_assoc($res)) {
        $mes_obs[] = $ligne;
    }
    mysqli_stmt_close($stmt);
}

$etats = [
    'attente' => ['En attente', 'text-bg-warning'],
    'validee' => ['Validée', 'text-bg-success'],
    'refusee' => ['Refusée', 'text-bg-secondary'],
];

$titre = "Carnet d'observations - Faune de Guyane";
$pleine_largeur = true;
require 'entete.php';
?>
<header class="fiche-hero" style="--c: #1F6F4A">
    <div class="container">
        <h1>Carnet d'observations</h1>
        <p class="page-chapo">Tu as croisé un animal en Guyane ? Note où et quand. Chaque observation est relue avant d'apparaître sur la carte.</p>
    </div>
</header>

<main class="container py-5">
    <?php if ($flash !== '') { ?>
        <div class="alert alert-success" role="status"><?= htmlspecialchars($flash) ?></div>
    <?php } ?>

    <div class="obs-grille">
        <section>
            <h2 class="h4 mb-3">Où a-t-on observé les animaux ?</h2>
            <div class="carte-ligne">
                <?php require 'vues/carte.php'; ?>
                <?php arsort($comptes); ?>
                <div class="top-communes">
                    <h3>Communes les plus observées</h3>
                    <?php if (count($comptes) === 0) { ?>
                        <p class="text-secondary">Pas encore d'observation validée.</p>
                    <?php } else { ?>
                        <ol>
                            <?php foreach (array_slice($comptes, 0, 5, true) as $nom_commune => $n) { ?>
                                <li><a href="observations.php?commune=<?= rawurlencode($nom_commune) ?>"><?= htmlspecialchars($nom_commune) ?></a> <span><?= (int) $n ?></span></li>
                            <?php } ?>
                        </ol>
                    <?php } ?>
                </div>
            </div>

            <h2 class="h4 mt-5 mb-3">Observations validées</h2>
            <?php if ($filtre_animal > 0 || $filtre_commune !== '') { ?>
                <p class="text-secondary">Filtre actif<?= $filtre_commune !== '' ? ' : ' . htmlspecialchars($filtre_commune) : '' ?>. <a href="observations.php">Tout voir</a></p>
            <?php } ?>
            <?php if (count($liste_obs) === 0) { ?>
                <div class="vide">
                    <p class="h5 mb-2">Aucune observation à afficher.</p>
                    <p class="mb-0">Les observations apparaissent ici après validation par l'administrateur.</p>
                </div>
            <?php } else { ?>
                <div class="obs-liste"><?php require 'vues/liste_observations.php'; ?></div>
            <?php } ?>
        </section>

        <aside id="formulaire" class="obs-cote">
            <?php if (count($animaux) === 0) { ?>
                <div class="obs-formulaire">
                    <h2 class="h5">Partager une observation</h2>
                    <p class="mb-0">Aucun animal pour le moment : impossible d'ajouter une observation.</p>
                    <?php require 'vues/vide_admin.php'; ?>
                </div>
            <?php } elseif (!$connecte) { ?>
                <div class="obs-formulaire">
                    <h2 class="h5">Partager une observation</h2>
                    <p>Connecte-toi pour ajouter une observation au carnet.</p>
                    <a class="btn btn-success" href="connexion.php">Connexion</a>
                    <a class="btn btn-outline-secondary" href="inscription.php">Créer un compte</a>
                </div>
            <?php } else { ?>
                <form method="post" class="obs-formulaire vstack gap-3">
                    <h2 class="h5 mb-0">Partager une observation</h2>
                    <?php foreach ($erreurs as $e) { ?>
                        <div class="alert alert-danger py-2 mb-0"><?= htmlspecialchars($e) ?></div>
                    <?php } ?>
                    <input type="hidden" name="action" value="ajouter">
                    <div>
                        <label for="animal_id" class="form-label">Animal</label>
                        <select class="form-select" id="animal_id" name="animal_id" required>
                            <option value="">Choisir un animal</option>
                            <?php foreach ($animaux as $a) { ?>
                                <option value="<?= (int) $a['id'] ?>" <?= $animal_form === (int) $a['id'] ? 'selected' : '' ?>><?= htmlspecialchars($a['nom']) ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div>
                        <label for="commune" class="form-label">Commune</label>
                        <select class="form-select" id="commune" name="commune" required>
                            <option value="">Choisir une commune</option>
                            <?php foreach ($communes as $nom => $pos) { ?>
                                <option value="<?= htmlspecialchars($nom) ?>" <?= $commune_form === $nom ? 'selected' : '' ?>><?= htmlspecialchars($nom) ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div>
                        <label for="date_observation" class="form-label">Date</label>
                        <input type="date" class="form-control" id="date_observation" name="date_observation"
                               value="<?= htmlspecialchars($date_form) ?>" max="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div>
                        <label for="commentaire" class="form-label">Commentaire (facultatif)</label>
                        <textarea class="form-control" id="commentaire" name="commentaire" rows="3" maxlength="500"
                                  placeholder="Ce que tu as vu, le lieu précis…"><?= htmlspecialchars($commentaire_form) ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-success">Envoyer l'observation</button>
                </form>

                <?php if (count($mes_obs) > 0) { ?>
                    <div class="obs-formulaire mt-4">
                        <h2 class="h5">Mes observations</h2>
                        <ul class="mes-obs">
                            <?php foreach ($mes_obs as $o) { ?>
                                <li>
                                    <div>
                                        <strong><?= htmlspecialchars($o['nom']) ?></strong>
                                        <span class="text-secondary"><?= htmlspecialchars($o['commune']) ?>, <?= htmlspecialchars(implode('/', array_reverse(explode('-', substr($o['date_observation'], 0, 10))))) ?></span>
                                    </div>
                                    <span class="badge <?= $etats[$o['statut']][1] ?? 'text-bg-secondary' ?>"><?= htmlspecialchars($etats[$o['statut']][0] ?? $o['statut']) ?></span>
                                    <form method="post">
                                        <input type="hidden" name="action" value="supprimer">
                                        <input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
                                        <button type="submit" class="lien-discret">Supprimer</button>
                                    </form>
                                </li>
                            <?php } ?>
                        </ul>
                    </div>
                <?php } ?>
            <?php } ?>
        </aside>
    </div>
</main>
<?php require 'pied.php'; ?>
