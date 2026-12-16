<?php
// Bouton favori. Variables attendues : $id_coeur (identifiant de l'animal) et $favoris (ses favoris)
$retour_coeur = basename($_SERVER['SCRIPT_NAME']);
$requete_coeur = $_SERVER['QUERY_STRING'] ?? '';  // absent avec « php -S » quand l'adresse n'a pas de « ? »
if ($requete_coeur !== '') {
    $retour_coeur .= '?' . str_replace('+', '%20', $requete_coeur);
}
$est_favori = in_array($id_coeur, $favoris, true);
?>
<?php if (isset($_SESSION['id'])) { ?>
    <form method="post" action="favori.php" class="coeur">
        <input type="hidden" name="animal_id" value="<?= (int) $id_coeur ?>">
        <input type="hidden" name="action" value="<?= $est_favori ? 'retirer' : 'ajouter' ?>">
        <input type="hidden" name="retour" value="<?= htmlspecialchars($retour_coeur) ?>">
        <button type="submit" class="coeur-bouton<?= $est_favori ? ' actif' : '' ?>"
                aria-label="<?= $est_favori ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>">
            <?= $est_favori ? '♥' : '♡' ?>
        </button>
    </form>
<?php } else { ?>
    <div class="coeur">
        <a class="coeur-bouton" href="connexion.php" title="Connecte-toi pour ajouter aux favoris" aria-label="Connecte-toi pour ajouter aux favoris">♡</a>
    </div>
<?php } ?>
