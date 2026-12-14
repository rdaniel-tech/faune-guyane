<?php
// Vue de la fiche d'un animal. Variables fournies par animal.php :
//   $animal, $liste (noms des milieux), $ids_milieux, $couleur, $caracs, $voisins, $precedent, $suivant, $favoris, $nb_obs, $obs_animal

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

    <div class="fiche-cote">
    <aside class="identite" aria-label="Fiche d'identité">
        <h2>Fiche d'identité</h2>
        <dl>
            <?php if (!empty($animal['nom_scientifique'])) { ?>
                <div><dt>Nom scientifique</dt><dd><em><?= htmlspecialchars($animal['nom_scientifique']) ?></em></dd></div>
            <?php } ?>
            <?php if (!empty($animal['categorie'])) { ?>
                <div><dt>Catégorie</dt><dd><a href="index.php?categorie=<?= rawurlencode($animal['categorie']) ?>"><?= htmlspecialchars($animal['categorie']) ?></a></dd></div>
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
        <?php if (count($caracs) > 0) { ?>
            <ul class="caracs" aria-label="Caractéristiques">
                <?php foreach ($caracs as $c) { ?>
                    <li><?= htmlspecialchars($c) ?></li>
                <?php } ?>
            </ul>
        <?php } ?>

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

    <?php require "vues/mini_carte.php"; ?>

    <aside class="identite carte-obs" aria-label="Observations">
        <h2>Observations</h2>
        <?php if ($nb_obs > 0) { ?>
            <p class="obs-nombre"><strong><?= (int) $nb_obs ?></strong> observation<?= $nb_obs > 1 ? 's' : '' ?> en Guyane</p>
            <ul class="mes-obs">
                <?php foreach ($obs_animal as $o) { ?>
                    <li>
                        <span><?= htmlspecialchars($o['commune']) ?></span>
                        <span class="text-secondary"><?= htmlspecialchars(implode('/', array_reverse(explode('-', substr($o['date_observation'], 0, 10))))) ?></span>
                    </li>
                <?php } ?>
            </ul>
            <p><a href="observations.php?animal=<?= (int) $animal['id'] ?>">Voir toutes les observations</a></p>
        <?php } else { ?>
            <p class="text-secondary">Personne n'a encore signalé cet animal.</p>
        <?php } ?>
        <a class="btn btn-success btn-sm" href="observations.php?animal=<?= (int) $animal['id'] ?>#formulaire">Je l'ai observé</a>
    </aside>
    </div>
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
