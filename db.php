<?php
require_once 'config.php';
mysqli_report(MYSQLI_REPORT_OFF);

$db = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$db) {
    die("Le site est momentanément indisponible.");
}
mysqli_set_charset($db, 'utf8mb4');
