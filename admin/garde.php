<?php
// Inclus en premier dans chaque page admin : refuse l'accès aux non-admins
session_start();
if (empty($_SESSION['est_admin'])) {
    http_response_code(403);
    die("Accès réservé aux administrateurs.");
}
