#!/bin/bash
# À lancer depuis la racine du projet : bash boost_fiche.sh
# Refait la page d'un animal (bandeau coloré, fiche d'identité, échelle de conservation,
# animal précédent / suivant, animaux du même milieu).
# Pour revenir en arrière : git checkout animal.php && git clean -f vues/fiche.php  (puis retirer le bloc CSS « Fiche animal v2 »)
set -e
for f in animal.php outils.php vues/coeur.php assets/css/style.css; do
    [ -f "$f" ] || { echo "ERREUR : $f introuvable. Lance ce script depuis la racine du projet (faune-guyane)."; exit 1; }
done
grep -q "function couleur_statut" outils.php || { echo "ERREUR : lance d'abord ajout_recents_comparateur.sh (étape précédente)."; exit 1; }

cat > animal.php <<'PHPEOF'
<?php
session_start();
require_once 'db.php';
require_once 'outils.php';

// Animal au hasard : on choisit un animal et on redirige vers sa page
if (isset($_GET['hasard'])) {
    $res = mysqli_query($db, "SELECT id FROM animaux ORDER BY RAND() LIMIT 1");
    $ligne = mysqli_fetch_assoc($res);
    header('Location: ' . ($ligne ? 'animal.php?id=' . (int) $ligne['id'] : 'index.php'));
    exit;
}

// Animal précédent ou suivant dans l'ordre alphabétique (on boucle au début ou à la fin)
function voisin_alphabetique($db, $id, $nom, $suivant) {
    $sql = $suivant
        ? "SELECT id, nom FROM animaux WHERE nom > ? ORDER BY nom ASC LIMIT 1"
        : "SELECT id, nom FROM animaux WHERE nom < ? ORDER BY nom DESC LIMIT 1";
    $stmt = mysqli_prepare($db, $sql);
    mysqli_stmt_bind_param($stmt, "s", $nom);
    mysqli_stmt_execute($stmt);
    $ligne = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$ligne) {
        $res = mysqli_query($db, $suivant
            ? "SELECT id, nom FROM animaux ORDER BY nom ASC LIMIT 1"
            : "SELECT id, nom FROM animaux ORDER BY nom DESC LIMIT 1");
        $ligne = mysqli_fetch_assoc($res);
    }
    return ($ligne && (int) $ligne['id'] !== $id) ? $ligne : null;
}

$id = (int) ($_GET['id'] ?? 0);

$stmt = mysqli_prepare($db, "SELECT a.id, a.nom, a.description, a.nom_scientifique, a.taille, a.regime, a.statut, a.anecdote,
        GROUP_CONCAT(m.nom ORDER BY m.nom SEPARATOR '||') AS milieux,
        GROUP_CONCAT(m.id ORDER BY m.nom SEPARATOR '||') AS milieux_ids
        FROM animaux a
        LEFT JOIN animal_milieu am ON am.animal_id = a.id
        LEFT JOIN milieux m ON m.id = am.milieu_id
        WHERE a.id = ?
        GROUP BY a.id");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$animal = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$animal) {
    http_response_code(404);
    $titre = 'Animal introuvable';
    require 'entete.php';
    echo '<h1>Animal introuvable</h1><p><a href="index.php">Retour à la liste des animaux</a></p>';
    require 'pied.php';
    exit;
}

$liste = $animal['milieux'] !== null && $animal['milieux'] !== '' ? explode('||', $animal['milieux']) : [];
$ids_milieux = $animal['milieux_ids'] !== null && $animal['milieux_ids'] !== '' ? explode('||', $animal['milieux_ids']) : [];
$couleur = count($liste) > 0 ? couleur_milieu($liste[0]) : '#7C8A82';

// Quatre animaux qui vivent dans le même milieu
$voisins = [];
$stmt = mysqli_prepare($db, "SELECT a.id, a.nom, a.nom_scientifique
        FROM animaux a
        JOIN animal_milieu am ON am.animal_id = a.id
        WHERE am.milieu_id IN (SELECT milieu_id FROM animal_milieu WHERE animal_id = ?)
          AND a.id <> ?
        GROUP BY a.id
        ORDER BY RAND() LIMIT 4");
mysqli_stmt_bind_param($stmt, "ii", $id, $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($ligne = mysqli_fetch_assoc($res)) {
    $voisins[] = $ligne;
}
mysqli_stmt_close($stmt);

$precedent = voisin_alphabetique($db, $id, $animal['nom'], false);
$suivant = voisin_alphabetique($db, $id, $animal['nom'], true);

$favoris = isset($_SESSION["id"]) ? ids_favoris($db, (int) $_SESSION["id"]) : [];

// Cookie des animaux récemment consultés (avant tout affichage)
memoriser_recent((int) $animal['id']);

$titre = $animal['nom'] . ' - Faune de Guyane';
$pleine_largeur = true;
require 'entete.php';
require 'vues/fiche.php';
require 'pied.php';
PHPEOF

cat > vues/fiche.php <<'PHPEOF'
<?php
// Vue de la fiche d'un animal. Variables fournies par animal.php :
//   $animal, $liste (noms des milieux), $ids_milieux, $couleur, $voisins, $precedent, $suivant, $favoris

// Échelle de conservation, du moins au plus préoccupant
$etapes = ['Préoccupation mineure', 'Quasi menacé', 'Vulnérable', 'En danger', 'En danger critique'];
$statut = $animal['statut'] ?? '';
?>
<header class="fiche-hero" style="--c: <?= htmlspecialchars($couleur) ?>">
    <div class="container">
        <div class="fiche-coeur">
            <?php $id_coeur = (int) $animal["id"]; require "vues/coeur.php"; ?>
        </div>

        <nav class="fil" aria-label="Fil d'Ariane">
            <a href="index.php">Accueil</a>
            <?php if (count($liste) > 0 && isset($ids_milieux[0])) { ?>
                <span aria-hidden="true">/</span>
                <a href="index.php?milieu=<?= (int) $ids_milieux[0] ?>"><?= htmlspecialchars($liste[0]) ?></a>
            <?php } ?>
            <span aria-hidden="true">/</span>
            <span aria-current="page"><?= htmlspecialchars($animal['nom']) ?></span>
        </nav>

        <h1><?= htmlspecialchars($animal['nom']) ?></h1>
        <?php if (!empty($animal['nom_scientifique'])) { ?>
            <p class="fiche-sci"><?= htmlspecialchars($animal['nom_scientifique']) ?></p>
        <?php } ?>

        <div class="fiche-puces">
            <?php foreach ($liste as $i => $nom_milieu) { ?>
                <?php if (isset($ids_milieux[$i])) { ?>
                    <a href="index.php?milieu=<?= (int) $ids_milieux[$i] ?>"><?= htmlspecialchars($nom_milieu) ?></a>
                <?php } else { ?>
                    <span><?= htmlspecialchars($nom_milieu) ?></span>
                <?php } ?>
            <?php } ?>
            <?php if (count($liste) === 0) { ?>
                <span>Milieu non précisé</span>
            <?php } ?>
        </div>

        <form method="post" action="comparateur.php" class="fiche-comparer">
            <input type="hidden" name="action" value="ajouter">
            <input type="hidden" name="id" value="<?= (int) $animal['id'] ?>">
            <button type="submit">Comparer avec un autre animal</button>
        </form>
    </div>
</header>

<main class="container fiche-corps" style="--c: <?= htmlspecialchars($couleur) ?>">
    <div class="fiche-principal">
        <?php if (!empty($animal['description'])) { ?>
            <p class="fiche-texte"><?= nl2br(htmlspecialchars($animal['description'])) ?></p>
        <?php } ?>

        <?php if (!empty($animal['anecdote'])) { ?>
            <aside class="anecdote">
                <h2>Le savais-tu ?</h2>
                <p><?= htmlspecialchars($animal['anecdote']) ?></p>
            </aside>
        <?php } ?>

        <?php if ($precedent || $suivant) { ?>
            <nav class="fiche-nav" aria-label="Autres animaux">
                <?php if ($precedent) { ?>
                    <a class="avant" href="animal.php?id=<?= (int) $precedent['id'] ?>">
                        <small>Précédent</small>
                        <span><?= htmlspecialchars($precedent['nom']) ?></span>
                    </a>
                <?php } ?>
                <?php if ($suivant) { ?>
                    <a class="apres" href="animal.php?id=<?= (int) $suivant['id'] ?>">
                        <small>Suivant</small>
                        <span><?= htmlspecialchars($suivant['nom']) ?></span>
                    </a>
                <?php } ?>
            </nav>
        <?php } ?>
    </div>

    <aside class="identite" aria-label="Fiche d'identité">
        <h2>Fiche d'identité</h2>
        <dl>
            <?php if (!empty($animal['nom_scientifique'])) { ?>
                <div><dt>Nom scientifique</dt><dd><em><?= htmlspecialchars($animal['nom_scientifique']) ?></em></dd></div>
            <?php } ?>
            <?php if (!empty($animal['taille'])) { ?>
                <div><dt>Taille</dt><dd><?= htmlspecialchars($animal['taille']) ?></dd></div>
            <?php } ?>
            <?php if (!empty($animal['regime'])) { ?>
                <div><dt>Régime</dt><dd><?= htmlspecialchars($animal['regime']) ?></dd></div>
            <?php } ?>
            <?php if (count($liste) > 0) { ?>
                <div><dt>Milieu<?= count($liste) > 1 ? 'x' : '' ?></dt><dd><?= htmlspecialchars(implode(', ', $liste)) ?></dd></div>
            <?php } ?>
        </dl>

        <div class="conservation">
            <h3>Conservation</h3>
            <?php if ($statut !== '') { ?>
                <ol class="echelle" aria-hidden="true">
                    <?php foreach ($etapes as $etape) { ?>
                        <li style="--s: <?= htmlspecialchars(couleur_statut($etape)) ?>"<?= $etape === $statut ? ' class="actif"' : '' ?>></li>
                    <?php } ?>
                </ol>
                <p class="statut-nom" style="--s: <?= htmlspecialchars(couleur_statut($statut)) ?>"><?= htmlspecialchars($statut) ?></p>
            <?php } else { ?>
                <p class="statut-inconnu">Statut non renseigné.</p>
            <?php } ?>
        </div>
    </aside>
</main>

<?php if (count($voisins) > 0) { ?>
    <section class="container voisins" style="--c: <?= htmlspecialchars($couleur) ?>">
        <h2>Dans le même milieu</h2>
        <div class="voisins-liste">
            <?php foreach ($voisins as $v) { ?>
                <a class="voisin" href="animal.php?id=<?= (int) $v['id'] ?>">
                    <strong><?= htmlspecialchars($v['nom']) ?></strong>
                    <?php if (!empty($v['nom_scientifique'])) { ?>
                        <em><?= htmlspecialchars($v['nom_scientifique']) ?></em>
                    <?php } ?>
                </a>
            <?php } ?>
        </div>
    </section>
<?php } ?>
PHPEOF

if ! grep -q "Fiche animal v2" assets/css/style.css; then
cat >> assets/css/style.css <<'CSSEOF'

/* Fiche animal v2 */
.fiche-hero { --c: #1F6F4A; position: relative; overflow: hidden; color: #fff; padding: 2rem 0 2.75rem;
    background:
        radial-gradient(60rem 26rem at 88% -25%, color-mix(in srgb, var(--c) 75%, #fff 8%), transparent 70%),
        radial-gradient(40rem 22rem at -5% 115%, color-mix(in srgb, var(--c) 55%, #000), transparent 70%),
        color-mix(in srgb, var(--c) 42%, #07130d); }
.fiche-hero::after { content: ""; position: absolute; right: -7rem; top: -7rem; width: 27rem; height: 27rem; border-radius: 50%;
    border: 2px solid rgba(255, 255, 255, .12);
    box-shadow: 0 0 0 2.5rem rgba(255, 255, 255, .045), 0 0 0 5rem rgba(255, 255, 255, .03);
    pointer-events: none; }
.fiche-hero > .container { position: relative; z-index: 1; }
.fiche-hero h1 { font-size: clamp(2.6rem, 7vw, 5rem); line-height: .98; margin: .9rem 0 .4rem; color: #fff;
    animation: monte .7s cubic-bezier(.2, .7, .2, 1) both; }
.fiche-sci { font-style: italic; font-size: 1.25rem; color: rgba(255, 255, 255, .82); margin: 0 0 1.4rem; }

.fil { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; font-size: .92rem; color: rgba(255, 255, 255, .75); padding-right: 3.5rem; }
.fil a { color: #fff; text-decoration: none; }
.fil a:hover { text-decoration: underline; }

.fiche-coeur { position: absolute; top: 0; right: 0; font-size: 1.9rem; line-height: 1; }
.fiche-coeur * { position: static !important; inset: auto !important; margin: 0 !important; transform: none !important; color: #fff !important; }

.fiche-puces { display: flex; flex-wrap: wrap; gap: .5rem; }
.fiche-puces a, .fiche-puces span { display: inline-flex; align-items: center; gap: .5rem; padding: .35rem .9rem; border-radius: 999px;
    background: rgba(255, 255, 255, .13); border: 1px solid rgba(255, 255, 255, .28); color: #fff; text-decoration: none; }
.fiche-puces a::before { content: ""; width: .55rem; height: .55rem; border-radius: 50%; background: #fff; opacity: .85; }
.fiche-puces a:hover { background: rgba(255, 255, 255, .24); }

.fiche-comparer { margin-top: 1.5rem; }
.fiche-comparer button { background: transparent; color: #fff; border: 1px solid rgba(255, 255, 255, .45); border-radius: .6rem; padding: .5rem 1rem; }
.fiche-comparer button:hover { background: rgba(255, 255, 255, .16); }

.fiche-corps { display: grid; grid-template-columns: minmax(0, 1fr) 21rem; gap: 2.5rem; padding-top: 2.5rem; padding-bottom: 3rem; align-items: start; }
.fiche-texte { font-size: 1.2rem; line-height: 1.8; max-width: 62ch; margin: 0 0 2rem; }

.anecdote { position: relative; max-width: 62ch; padding: 1.4rem 1.6rem 1.4rem 4rem; border-radius: 1rem;
    background: color-mix(in srgb, var(--c) 12%, var(--bs-tertiary-bg, #fff)); border: 1px solid color-mix(in srgb, var(--c) 35%, transparent); }
.anecdote::before { content: "\201C"; position: absolute; left: 1.1rem; top: .2rem; font-size: 4.5rem; line-height: 1; color: var(--c); opacity: .85; }
.anecdote h2 { font-size: 1.05rem; margin: 0 0 .4rem; }
.anecdote p { margin: 0; line-height: 1.6; }

.fiche-nav { display: flex; justify-content: space-between; gap: 1rem; margin-top: 2.25rem; max-width: 62ch; }
.fiche-nav a { display: flex; flex-direction: column; gap: .1rem; padding: .7rem 1rem; border: 1px solid var(--bs-border-color); border-radius: .8rem; text-decoration: none; color: inherit; min-width: 9rem; }
.fiche-nav a:hover { border-color: var(--c); }
.fiche-nav small { color: var(--bs-secondary-color); }
.fiche-nav .apres { margin-left: auto; text-align: right; }

.identite { position: sticky; top: 1.5rem; padding: 1.4rem; border-radius: 1rem; background: var(--bs-tertiary-bg, #fff); border: 1px solid var(--bs-border-color); border-top: 4px solid var(--c); }
.identite h2 { font-size: 1.1rem; margin: 0 0 1rem; }
.identite dl { margin: 0; }
.identite dl > div { padding: .65rem 0; border-top: 1px solid var(--bs-border-color); }
.identite dl > div:first-child { border-top: 0; padding-top: 0; }
.identite dt { font-size: .85rem; font-weight: 400; color: var(--bs-secondary-color); }
.identite dd { margin: 0; font-weight: 600; }
.conservation { margin-top: .5rem; padding-top: 1rem; border-top: 1px solid var(--bs-border-color); }
.conservation h3 { font-size: .85rem; font-weight: 400; color: var(--bs-secondary-color); margin: 0 0 .6rem; }
.echelle { list-style: none; display: grid; grid-template-columns: repeat(5, 1fr); gap: .3rem; padding: 0; margin: 0 0 .7rem; }
.echelle li { height: .55rem; border-radius: 999px; background: color-mix(in srgb, var(--s) 28%, transparent); }
.echelle li.actif { background: var(--s); transform: scaleY(1.7); box-shadow: 0 0 0 3px color-mix(in srgb, var(--s) 30%, transparent); }
.statut-nom { margin: 0; font-weight: 700; color: var(--s); }
.statut-inconnu { margin: 0; color: var(--bs-secondary-color); }

.voisins { padding-bottom: 3.5rem; }
.voisins h2 { font-size: 1.4rem; margin-bottom: 1rem; }
.voisins-liste { display: grid; grid-template-columns: repeat(auto-fill, minmax(13rem, 1fr)); gap: 1rem; }
.voisin { display: flex; flex-direction: column; gap: .15rem; padding: 1rem 1.1rem; border-radius: .9rem; background: var(--bs-tertiary-bg, #fff);
    border: 1px solid var(--bs-border-color); border-left: 5px solid var(--c); color: inherit; text-decoration: none; transition: transform .15s, box-shadow .15s; }
.voisin:hover { transform: translateY(-3px); box-shadow: 0 .6rem 1.2rem rgba(0, 0, 0, .15); }
.voisin em { font-size: .9rem; color: var(--bs-secondary-color); }

@media (max-width: 900px) {
    .fiche-corps { grid-template-columns: 1fr; }
    .identite { position: static; }
}
@media (prefers-reduced-motion: reduce) {
    .fiche-hero h1 { animation: none; }
    .voisin { transition: none; }
    .voisin:hover { transform: none; }
}
CSSEOF
fi

for f in animal.php vues/fiche.php; do php -l "$f" | grep -v "^No syntax errors" || true; done
echo "Terminé. Lance le site : php -S localhost:8000 puis ouvre une fiche animal."
