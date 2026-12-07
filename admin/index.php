<?php
require 'garde.php';
require_once '../db.php';

$nb_animaux = (int) mysqli_fetch_assoc(mysqli_query($db, "SELECT COUNT(*) AS n FROM animaux"))['n'];
$nb_milieux = (int) mysqli_fetch_assoc(mysqli_query($db, "SELECT COUNT(*) AS n FROM milieux"))['n'];
$nb_users = (int) mysqli_fetch_assoc(mysqli_query($db, "SELECT COUNT(*) AS n FROM utilisateurs"))['n'];

$base = '../';
$titre = 'Administration';
require '../entete.php';
require 'menu.php';
?>
<h1 class="mb-4">Administration</h1>
<div class="row g-3">
    <div class="col-md-4"><div class="p-4 border rounded"><div class="display-5 titre"><?= $nb_animaux ?></div><div>animaux</div><a href="animaux.php">Gérer les animaux</a></div></div>
    <div class="col-md-4"><div class="p-4 border rounded"><div class="display-5 titre"><?= $nb_milieux ?></div><div>milieux</div><a href="milieux.php">Gérer les milieux</a></div></div>
    <div class="col-md-4"><div class="p-4 border rounded"><div class="display-5 titre"><?= $nb_users ?></div><div>comptes</div></div></div>
</div>
<?php require '../pied.php'; ?>
