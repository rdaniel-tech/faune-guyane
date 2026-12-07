<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['reinitialiser'])) {
        // Suppression : on remet une date d'expiration dans le passé
        setcookie('theme', '', ['expires' => time() - 3600, 'path' => '/']);
    } elseif (in_array($_POST['theme'] ?? '', ['clair', 'sombre'], true)) {
        // Ajout ou modification : même appel, la valeur est remplacée
        setcookie('theme', $_POST['theme'], [
            'expires' => time() + 30 * 24 * 3600,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}
header('Location: index.php');
exit;
