<?php
// Lien « Ajouter un animal », affiché seulement aux administrateurs dans les messages « Aucun animal ».
// Variable facultative : $base ('' à la racine, '../' dans le dossier admin)
if (!empty($_SESSION['est_admin'])) { ?>
    <p class="mt-3 mb-0"><a class="btn btn-success" href="<?= $base ?? '' ?>admin/animal_form.php">Ajouter un animal</a></p>
<?php } ?>
