<?php
session_start();
require_once 'db.php';
require_once 'outils.php';

// Les milieux (avec leur présentation si la base est à jour)
$milieux = [];
$res = mysqli_query($db, "SELECT id, nom, description, fait_cle FROM milieux ORDER BY nom");
if (!$res) {
    $res = mysqli_query($db, "SELECT id, nom FROM milieux ORDER BY nom");
}
if ($res) {
    while ($ligne = mysqli_fetch_assoc($res)) {
        $milieux[(int) $ligne['id']] = $ligne;
    }
}
$ids_zones = [];
foreach ($milieux as $id => $m) {
    $ids_zones[$m['nom']] = $id;
}

// Les animaux de chaque milieu
$animaux_milieu = [];
$res = mysqli_query($db, "SELECT am.milieu_id, a.id, a.nom FROM animal_milieu am JOIN animaux a ON a.id = am.animal_id ORDER BY a.nom");
if ($res) {
    while ($ligne = mysqli_fetch_assoc($res)) {
        $animaux_milieu[(int) $ligne['milieu_id']][] = $ligne;
    }
}

// Les observations validées, par commune et par animal
$obs_communes = [];
$res = mysqli_query($db, "SELECT o.commune, a.id AS animal_id, a.nom, COUNT(*) AS n, MAX(o.date_observation) AS dernier
        FROM observations o JOIN animaux a ON a.id = o.animal_id
        WHERE o.statut = 'validee'
        GROUP BY o.commune, a.id, a.nom
        ORDER BY o.commune, n DESC, a.nom");
if ($res) {
    while ($ligne = mysqli_fetch_assoc($res)) {
        $obs_communes[$ligne['commune']][] = $ligne;
    }
}

$communes = communes_guyane();
$g = geometrie_carte();
$mini = false;
$etiquettes = true;
$actifs = [];

$titre = 'Carte de la Guyane - Faune de Guyane';
$pleine_largeur = true;
require 'entete.php';
?>
<header class="fiche-hero" style="--c: #1F6F4A">
    <div class="container">
        <h1>Carte de la Guyane</h1>
        <p class="page-chapo">Explore les milieux où vivent les animaux, puis les communes où ils ont été observés.</p>
    </div>
</header>

<main class="container py-5">
    <section class="carte-appli" data-carte data-mode="milieux">
        <div class="carte-barre" role="group" aria-label="Choisir ce que la carte montre" hidden>
            <button type="button" data-mode-bouton="milieux" aria-pressed="true">Les milieux</button>
            <button type="button" data-mode-bouton="communes" aria-pressed="false">Les communes</button>
        </div>

        <div class="carte-disposition">
            <figure class="carte-svg grande">
                <svg viewBox="-30 -50 450 530" role="group" aria-label="Carte schématique de la Guyane">
                    <?php require 'vues/carte_zones.php'; ?>

                    <g class="couche-communes">
                        <?php $i = 0;
                        foreach ($communes as $nom => $pos) {
                            $xy = projeter_guyane($pos[0], $pos[1]);
                            $liste_obs = $obs_communes[$nom] ?? [];
                            $total = 0;
                            foreach ($liste_obs as $o) {
                                $total += (int) $o['n'];
                            }
                            $rayon = $total > 0 ? 8 + min($total, 8) : 4.5; ?>
                            <a class="commune" data-cle="c<?= $i ?>" href="observations.php?commune=<?= rawurlencode($nom) ?>" aria-label="<?= htmlspecialchars($nom) ?> : <?= $total ?> observation<?= $total > 1 ? 's' : '' ?>">
                                <circle class="point<?= $total > 0 ? ' actif' : '' ?>" cx="<?= $xy[0] ?>" cy="<?= $xy[1] ?>" r="<?= $rayon ?>"/>
                                <?php if ($total > 0) { ?>
                                    <text x="<?= $xy[0] ?>" y="<?= $xy[1] + 3.5 ?>" text-anchor="middle"><?= $total ?></text>
                                <?php } ?>
                                <title><?= htmlspecialchars($nom) ?></title>
                            </a>
                            <?php $i++;
                        } ?>
                    </g>
                </svg>
                <figcaption>Carte schématique : les formes et les positions sont approximatives.</figcaption>
            </figure>

            <aside class="carte-panneau" aria-live="polite">
                <div data-panneau="intro-milieux">
                    <h2>Les milieux de Guyane</h2>
                    <p>Passe sur une zone de la carte, ou touche-la, pour découvrir ce milieu et ses animaux.</p>
                    <div class="carte-choix">
                        <?php foreach ($milieux as $id => $m) { ?>
                            <button type="button" data-voir="m<?= (int) $id ?>" style="--c: <?= htmlspecialchars(couleur_milieu($m['nom'])) ?>"><?= htmlspecialchars($m['nom']) ?></button>
                        <?php } ?>
                    </div>
                </div>

                <div data-panneau="intro-communes" hidden>
                    <h2>Les communes</h2>
                    <p>Les points jaunes sont les communes où des animaux ont été observés. Choisis-en une pour voir lesquels.</p>
                    <p class="text-secondary">Les observations viennent du <a href="observations.php">carnet d'observations</a> et sont relues avant d'apparaître ici.</p>
                </div>

                <?php foreach ($milieux as $id => $m) {
                    $liste_a = $animaux_milieu[$id] ?? []; ?>
                    <article data-panneau="m<?= (int) $id ?>" class="panneau-milieu" style="--c: <?= htmlspecialchars(couleur_milieu($m['nom'])) ?>" hidden>
                        <h2><?= htmlspecialchars($m['nom']) ?></h2>
                        <?php if (!empty($m['description'])) { ?>
                            <p><?= htmlspecialchars(extrait($m['description'], 230)) ?></p>
                        <?php } ?>
                        <?php if (!empty($m['fait_cle'])) { ?>
                            <p class="fait-cle-court"><?= htmlspecialchars($m['fait_cle']) ?></p>
                        <?php } ?>
                        <p class="panneau-titre"><?= count($liste_a) ?> <?= count($liste_a) > 1 ? 'animaux' : 'animal' ?> dans ce milieu</p>
                        <div class="puces">
                            <?php foreach (array_slice($liste_a, 0, 8) as $a) { ?>
                                <a href="animal.php?id=<?= (int) $a['id'] ?>"><?= htmlspecialchars($a['nom']) ?></a>
                            <?php } ?>
                            <?php if (count($liste_a) > 8) { ?>
                                <a href="index.php?milieu=<?= (int) $id ?>">+ <?= count($liste_a) - 8 ?> autres</a>
                            <?php } ?>
                        </div>
                        <p class="panneau-actions">
                            <a class="btn btn-success btn-sm" href="milieu.php?id=<?= (int) $id ?>">Découvrir ce milieu</a>
                            <a class="btn btn-outline-secondary btn-sm" href="index.php?milieu=<?= (int) $id ?>">Voir les animaux</a>
                        </p>
                    </article>
                <?php } ?>

                <?php $i = 0;
                foreach ($communes as $nom => $pos) {
                    $liste_obs = $obs_communes[$nom] ?? [];
                    $total = 0;
                    foreach ($liste_obs as $o) {
                        $total += (int) $o['n'];
                    } ?>
                    <article data-panneau="c<?= $i ?>" class="panneau-commune" hidden>
                        <h2><?= htmlspecialchars($nom) ?></h2>
                        <?php if ($total === 0) { ?>
                            <p class="text-secondary">Aucune observation validée ici pour le moment.</p>
                        <?php } else { ?>
                            <p class="panneau-titre"><?= $total ?> observation<?= $total > 1 ? 's' : '' ?> validée<?= $total > 1 ? 's' : '' ?></p>
                            <ul class="mes-obs">
                                <?php foreach (array_slice($liste_obs, 0, 6) as $o) { ?>
                                    <li>
                                        <a href="animal.php?id=<?= (int) $o['animal_id'] ?>"><?= htmlspecialchars($o['nom']) ?></a>
                                        <span class="text-secondary"><?= (int) $o['n'] ?> fois, dernière le <?= htmlspecialchars(implode('/', array_reverse(explode('-', substr($o['dernier'], 0, 10))))) ?></span>
                                    </li>
                                <?php } ?>
                            </ul>
                        <?php } ?>
                        <p class="panneau-actions">
                            <?php if ($total > 0) { ?>
                                <a class="btn btn-success btn-sm" href="observations.php?commune=<?= rawurlencode($nom) ?>">Toutes les observations</a>
                            <?php } ?>
                            <a class="btn btn-outline-secondary btn-sm" href="observations.php#formulaire">Ajouter une observation</a>
                        </p>
                    </article>
                    <?php $i++;
                } ?>
            </aside>
        </div>
    </section>
</main>
<script src="assets/js/carte.js" defer></script>
<?php require 'pied.php'; ?>
