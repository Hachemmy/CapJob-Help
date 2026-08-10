<?php
// ============================================================
// CapJob&Help — Sécurité : CSRF + protection anti brute-force
// ============================================================
// Ce fichier est requis sur toutes les pages qui gèrent des POST.

// Nombre maximal de tentatives de connexion avant blocage.
const MAX_TENTATIVES = 5;
// Durée de blocage (en minutes).
const BLOCAGE_MINUTES = 15;

// ------------------------------------------------------------
// Protection CSRF
// ------------------------------------------------------------

// Génère (ou réutilise) le jeton CSRF de la session.
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Renvoie le champ caché <input> à insérer dans chaque formulaire POST.
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

// Vérifie le jeton CSRF envoyé dans $_POST.
function verifier_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return isset($_SESSION['csrf_token'])
        && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

// ------------------------------------------------------------
// Anti brute-force (table tentatives_login)
// ------------------------------------------------------------

// Adresse IP du visiteur.
function ip_visiteur(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

// Vérifie si le couple e-mail/IP a dépassé le nombre d'échecs autorisé.
function trop_de_tentatives(PDO $pdo, string $email): bool
{
    $stmt = $pdo->prepare(
        'SELECT compteur FROM tentatives_login
         WHERE email = :email AND ip = :ip
           AND dernier_echec > DATE_SUB(NOW(), INTERVAL :minutes MINUTE)'
    );
    $stmt->execute([':email' => $email, ':ip' => ip_visiteur(), ':minutes' => BLOCAGE_MINUTES]);
    $row = $stmt->fetch();
    return $row !== false && (int) $row['compteur'] >= MAX_TENTATIVES;
}

// Enregistre un échec de connexion (incrémente le compteur).
function enregistrer_echec(PDO $pdo, string $email): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO tentatives_login (email, ip, compteur, dernier_echec)
         VALUES (:email, :ip, 1, NOW())
         ON DUPLICATE KEY UPDATE
           compteur = compteur + 1,
           dernier_echec = NOW()'
    );
    $stmt->execute([':email' => $email, ':ip' => ip_visiteur()]);
}

// Réinitialise le compteur après une connexion réussie.
function reinitialiser_tentatives(PDO $pdo, string $email): void
{
    $stmt = $pdo->prepare('DELETE FROM tentatives_login WHERE email = :email AND ip = :ip');
    $stmt->execute([':email' => $email, ':ip' => ip_visiteur()]);
}
