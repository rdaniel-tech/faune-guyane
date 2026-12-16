<?php
// Vue de la page d'accueil. Variables fournies par index.php :
//   $milieux (id, nom, nb), $animaux (id, nom, description, milieux), $total, $filtre, $q

// Couleur du hero : celle du milieu choisi, vert forêt par défaut
$teinte = '#1F6F4A';
foreach ($milieux as $m) {
    if ($filtre === (int) $m['id']) {
        $teinte = couleur_milieu($m['nom']);
    }
}
?>
<header class="hero" style="--accent: <?= htmlspecialchars($teinte) ?>">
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

        <?php if ($filtre > 0) { ?>
    <p class="milieu-lien"><a href="milieu.php?id=<?= (int) $filtre ?>">En savoir plus sur ce milieu</a></p>
    <?php } ?>
    <form class="recherche" method="get" action="index.php" role="search">
            <?php if ($filtre > 0) { ?>
                <input type="hidden" name="milieu" value="<?= (int) $filtre ?>">
            <?php } ?>
            <label for="q" class="visually-hidden">Rechercher un animal</label>
            <input type="search" id="q" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Rechercher un animal" maxlength="60">
            <?php if (!empty($liste_categories)) { ?>
                <label for="categorie" class="visually-hidden">Catégorie</label>
                <select id="categorie" name="categorie">
                    <option value="">Toutes les catégories</option>
                    <?php foreach ($liste_categories as $cat) { ?>
                        <option value="<?= htmlspecialchars($cat) ?>" <?= ($categorie_choisie ?? '') === $cat ? 'selected' : '' ?>><?= htmlspecialchars($cat) ?></option>
                    <?php } ?>
                </select>
            <?php } ?>
            <?php if (!empty($liste_caracs)) { ?>
                <label for="carac" class="visually-hidden">Caractéristique</label>
                <select id="carac" name="carac">
                    <option value="">Toutes les caractéristiques</option>
                    <?php foreach ($liste_caracs as $car) { ?>
                        <option value="<?= (int) $car['id'] ?>" <?= ($carac_choisie ?? 0) === (int) $car['id'] ? 'selected' : '' ?>><?= htmlspecialchars($car['nom']) ?></option>
                    <?php } ?>
                </select>
            <?php } ?>
            <button type="submit">Rechercher</button>
            <a href="animal.php?hasard=1">Animal au hasard</a>
        </form>
    </div>
</header>

<main class="container py-5">
    <?php if ($filtre === 0 && $q === '' && empty($categorie_choisie) && empty($carac_choisie)) { require "vues/du_jour.php"; } ?>
    <?php if ($filtre === 0 && $q === '' && empty($categorie_choisie) && empty($carac_choisie)) { require "vues/milieux_cartes.php"; } ?>
    <?php if ($filtre === 0 && $q === '') { require "vues/recents.php"; } ?>
    <?php if (count($animaux) === 0) { ?>
        <div class="vide">
            <?php if ($total === 0) { ?>
                <p class="h5 mb-2">Aucun animal pour le moment.</p>
                <?php require 'vues/vide_admin.php'; ?>
            <?php } else { ?>
                <?php if ($q !== '') { ?>
                    <p class="h5 mb-2">Aucun animal ne correspond à « <?= htmlspecialchars($q) ?> ».</p>
                <?php } elseif ($filtre > 0) { ?>
                    <p class="h5 mb-2">Aucun animal dans ce milieu pour le moment.</p>
                <?php } else { ?>
                    <p class="h5 mb-2">Aucun animal ne correspond à ces filtres.</p>
                <?php } ?>
                <a href="index.php">Voir tous les animaux</a>
            <?php } ?>
        </div>
    <?php } else { ?>
        <div class="fiches">
            <?php foreach ($animaux as $a) {
                $liste = $a['milieux'] !== null && $a['milieux'] !== '' ? explode('||', $a['milieux']) : [];
                $couleur = count($liste) > 0 ? couleur_milieu($liste[0]) : '#7C8A82';
            ?>
                <article class="fiche" style="--c: <?= htmlspecialchars($couleur) ?>">
<?php $id_coeur = (int) $a["id"]; require "vues/coeur.php"; ?>
                    <h2><a class="lien-fiche stretched-link" href="animal.php?id=<?= (int) $a['id'] ?>"><?= htmlspecialchars($a['nom']) ?></a></h2>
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
    <?php if ($filtre === 0 && $q === '' && empty($categorie_choisie) && empty($carac_choisie)) { require "vues/observations_recentes.php"; } ?>
</main>
