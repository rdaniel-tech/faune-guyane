<?php
// Réservé aux administrateurs : sinon erreur 403
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['est_admin'])) {
    http_response_code(403);
    exit('Accès refusé : cette page est réservée aux administrateurs.');
}
