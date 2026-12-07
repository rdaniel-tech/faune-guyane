<?php require_once 'garde.php'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><title>Administration</title></head>
<body>
    <h1>Administration</h1>
    <?php include 'menu.php'; ?>
    <p>Bonjour <?= htmlspecialchars($_SESSION['pseudo']) ?>, choisis une section ci-dessus.</p>
</body>
</html>
