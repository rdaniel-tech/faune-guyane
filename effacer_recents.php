<?php
// Supprime le cookie des animaux récemment consultés (formulaire POST uniquement)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    setcookie('recents', '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    unset($_COOKIE['recents']);
}
header('Location: index.php');
exit;
