<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security.php';
session_start_secure();

// La déconnexion se fait uniquement en POST avec un jeton CSRF valide.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifier_csrf()) {
    http_response_code(403);
    redirect('../index.php');
}

deconnexion();
redirect('../index.php');
