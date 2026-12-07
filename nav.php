<?php
// On ne fait jamais confiance à la valeur du cookie : seules deux valeurs sont acceptées
$theme = $_COOKIE['theme'] ?? 'clair';
if ($theme === 'sombre') { ?>
    <style>
        body { background: #1b1b1b; color: #eee; }
        a { color: #8cc8ff; }
    </style>
<?php } ?>
<nav>
    <a href="index.php">Accueil</a>
    <?php if (!empty($_SESSION["est_admin"])) { ?>| <a href="admin/index.php">Administration</a><?php } ?>
    <?php if (isset($_SESSION['id'])) { ?>
        | Connecté : <?= htmlspecialchars($_SESSION['pseudo']) ?>
        | <a href="deconnexion.php">Déconnexion</a>
        <form method="post" action="supprimer_compte.php" style="display:inline;"
              onsubmit="return confirm('Supprimer définitivement ton compte ?');">
            <button type="submit">Supprimer mon compte</button>
        </form>
    <?php } else { ?>
        | <a href="inscription.php">Inscription</a>
        | <a href="connexion.php">Connexion</a>
    <?php } ?>
    |
    <form method="post" action="preferences.php" style="display:inline;">
        Thème :
        <button type="submit" name="theme" value="clair">Clair</button>
        <button type="submit" name="theme" value="sombre">Sombre</button>
        <button type="submit" name="reinitialiser" value="1">Réinitialiser</button>
    </form>
</nav>
