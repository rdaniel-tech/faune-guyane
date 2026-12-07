<?php
// Vue de la page d'accueil. Variables fournies par index.php :
//   $milieux (id, nom, nb), $animaux (nom, description, milieux), $total, $filtre
?>
<header class="hero">
    <div class="container">
        <h1>Faune de Guyane</h1>
        <p class="chapo">Les animaux de la forêt, de la mangrove, des fleuves et de la savane. Choisis un milieu pour ne voir que ceux qui y vivent.</p>

        <nav class="puces" aria-label="Filtrer par milieu">
            <a class="puce" href="index.php" <?= $filtre === 0 ? 'aria-current="page"' : '' ?>>
                Tous <span class="nb"><?= (int) $total ?></span>
            </a>
            <?php foreach ($milieux as $m) { ?>
                <a class="puce" style="--c: <?= htmlspecialchars(couleur_milieu($m['nom'])) ?>"
                   href="index.php?milieu=<?= (int) $m['id'] ?>"
                   <?= $filtre === (int) $m['id'] ? 'aria-current="page"' : '' ?>>
                    <?= htmlspecialchars($m['nom']) ?> <span class="nb"><?= (int) $m['nb'] ?></span>
                </a>
            <?php } ?>
        </nav>
    </div>
</header>

<main class="container py-5">
    <?php if (count($animaux) === 0) { ?>
        <div class="vide">
            <p class="h5 mb-2">Aucun animal dans ce milieu pour le moment.</p>
            <a href="index.php">Voir tous les animaux</a>
        </div>
    <?php } else { ?>
        <div class="fiches">
            <?php foreach ($animaux as $a) {
                $liste = $a['milieux'] !== null && $a['milieux'] !== '' ? explode('||', $a['milieux']) : [];
                $couleur = count($liste) > 0 ? couleur_milieu($liste[0]) : '#7C8A82';
            ?>
                <article class="fiche" style="--c: <?= htmlspecialchars($couleur) ?>">
                    <h2><?= htmlspecialchars($a['nom']) ?></h2>
                    <p><?= htmlspecialchars($a['description'] ?? '') ?></p>
                    <div class="milieux">
                        <?php foreach ($liste as $nom_milieu) { ?>
                            <span class="etiquette" style="--c: <?= htmlspecialchars(couleur_milieu($nom_milieu)) ?>"><?= htmlspecialchars($nom_milieu) ?></span>
                        <?php } ?>
                        <?php if (count($liste) === 0) { ?>
                            <span class="etiquette">Milieu non précisé</span>
                        <?php } ?>
                    </div>
                </article>
            <?php } ?>
        </div>
    <?php } ?>
</main>
