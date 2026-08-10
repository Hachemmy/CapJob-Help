<?php
// ============================================================
// CapJob&Help — Connexion PDO à MySQL
// ============================================================
// À ADAPTER lors de la mise en ligne :
//   - DB_HOST  : généralement 'localhost' sur les hébergements gratuits
//   - DB_NAME  : préfixé par votre hébergeur (ex : u123456789_capjob)
//   - DB_USER  : préfixé par votre hébergeur (ex : u123456789_user)
//   - DB_PASS  : mot de passe créé dans phpMyAdmin
// Ces informations sont données dans le panneau d'administration de
// votre hébergement (onglet "Base de données").

// '127.0.0.1' force la connexion TCP (plus fiable en local que 'localhost',
// qui passe par un socket Unix dont l'emplacement peut différer).
const DB_HOST = '127.0.0.1';
const DB_NAME = 'capjob_help';
const DB_USER = 'root';
const DB_PASS = '';

// 'production' = erreurs masquées aux visiteurs ; 'dev' = erreurs visibles.
const APP_ENV = 'dev';

// Gestion des erreurs selon l'environnement.
if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', __DIR__ . '/../logs/php_errors.log');
} else {
    ini_set('display_errors', '1');
    ini_set('log_errors', '1');
    ini_set('error_log', __DIR__ . '/../logs/php_errors.log');
}

// Crée le dossier de logs s'il n'existe pas.
if (!is_dir(__DIR__ . '/../logs')) {
    @mkdir(__DIR__ . '/../logs', 0755, true);
}

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    if (APP_ENV === 'production') {
        error_log('Erreur SQL : ' . $e->getMessage());
        http_response_code(500);
        die('Erreur de connexion à la base de données. Veuillez réessayer plus tard.');
    }
    die('Erreur de connexion à la base de données : ' . htmlspecialchars($e->getMessage()));
}
