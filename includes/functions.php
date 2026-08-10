<?php
// ============================================================
// CapJob&Help — Fonctions utilitaires et authentification
// ============================================================

// Démarre une session (si aucune n'est active) avec des cookies durcis :
// httponly, SameSite=Lax, Secure quand le site est en HTTPS.
function session_start_secure(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

// Échappe une chaîne pour un affichage HTML sûr (anti-XSS).
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// Redirige vers une URL puis stoppe l'exécution.
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

// Renvoie une valeur propre d'un champ POST (ou null si absent).
function post(string $key): ?string
{
    return isset($_POST[$key]) ? trim((string) $_POST[$key]) : null;
}

// Clé secrète utilisée pour signer le cookie "se souvenir de moi".
const COOKIE_SECRET = 'CapJobHelp_Cle_Secrete_2026';

// Vérifie si une entreprise est connectée.
function est_connecte(): bool
{
    return isset($_SESSION['entreprise_id']);
}

// Signe une valeur pour le cookie "se souvenir de moi".
function signer_cookie(int $id): string
{
    return hash_hmac('sha256', (string) $id, COOKIE_SECRET);
}

// Crée le cookie "se souvenir de moi" (30 jours).
function remember_me(int $id_entreprise): void
{
    setcookie(
        'remember_entreprise',
        $id_entreprise . '.' . signer_cookie($id_entreprise),
        time() + 30 * 24 * 3600,
        '/',
        '',
        false,
        true
    );
}

// Restaure la session à partir du cookie "se souvenir de moi".
// Retourne l'id_entreprise si le cookie est valide, sinon null.
function verifier_remember_me(): ?int
{
    if (!isset($_COOKIE['remember_entreprise'])) {
        return null;
    }
    [$id, $signature] = array_pad(explode('.', $_COOKIE['remember_entreprise'], 2), 2, '');
    if (!is_numeric($id) || !hash_equals(signer_cookie((int) $id), $signature)) {
        return null;
    }
    return (int) $id;
}

// Déconnecte l'entreprise (session + cookie).
function deconnexion(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        setcookie(session_name(), '', time() - 42000, '/');
    }
    session_destroy();
    setcookie('remember_entreprise', '', time() - 42000, '/');
}

// Bloque l'accès à une page si l'utilisateur n'est pas connecté.
function exiger_connexion(): void
{
    if (!est_connecte()) {
        redirect('../loginEntreprise.php');
    }
}

// Correspondance entre la valeur "handicap" et son libellé d'affichage.
function libelle_handicap(string $handicap): string
{
    $libelles = [
        'moteur'   => 'Mobilité réduite',
        'visuel'   => 'Malvoyants',
        'auditif'  => 'Sourds et malentendants',
        'cognitif' => 'Troubles cognitifs',
    ];
    return $libelles[$handicap] ?? $handicap;
}

// Récupère les offres d'emploi (de toutes les entreprises par défaut,
// ou d'une entreprise précise).
function get_offres(PDO $pdo, ?int $entreprise_id = null): array
{
    if ($entreprise_id === null) {
        $sql = "SELECT o.*, e.nom AS entreprise, e.contact, e.adresse
                FROM offres o
                JOIN entreprises e ON e.id_entreprise = o.entreprise_id
                ORDER BY o.date_creation DESC";
        $stmt = $pdo->query($sql);
    } else {
        $sql = "SELECT o.*, e.nom AS entreprise, e.contact, e.adresse
                FROM offres o
                JOIN entreprises e ON e.id_entreprise = o.entreprise_id
                WHERE o.entreprise_id = :id
                ORDER BY o.date_creation DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $entreprise_id]);
    }
    return $stmt->fetchAll();
}

// Recherche et filtre les offres pour la page client :
// $q = mot-clé (poste, description ou entreprise), $handicap = catégorie.
function rechercher_offres(PDO $pdo, string $q = '', string $handicap = ''): array
{
    $conditions = [];
    $params = [];

    if ($q !== '') {
        $conditions[] = '(o.poste LIKE :q1 OR o.description LIKE :q2 OR e.nom LIKE :q3)';
        $params[':q1'] = '%' . $q . '%';
        $params[':q2'] = '%' . $q . '%';
        $params[':q3'] = '%' . $q . '%';
    }

    $handicaps_valides = ['moteur', 'visuel', 'auditif', 'cognitif'];
    if (in_array($handicap, $handicaps_valides, true)) {
        $conditions[] = 'o.handicap = :handicap';
        $params[':handicap'] = $handicap;
    }

    $sql = "SELECT o.*, e.nom AS entreprise, e.contact, e.adresse
            FROM offres o
            JOIN entreprises e ON e.id_entreprise = o.entreprise_id";
    if ($conditions) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }
    $sql .= ' ORDER BY o.date_creation DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Récupère les messages.
// Si $entreprise_id est fourni : messages destinés à cette entreprise
// (liés à une de ses offres). Les messages généraux du support
// (entreprise_id NULL) ne sont visibles que par les admins.
function get_messages(PDO $pdo, ?int $entreprise_id = null, bool $est_admin = false): array
{
    $sql = "SELECT m.*, o.poste AS offre_poste
            FROM messages m
            LEFT JOIN offres o ON o.id_offre = m.offre_id";

    if ($entreprise_id !== null) {
        if ($est_admin) {
            $sql .= " WHERE m.entreprise_id = :id OR m.entreprise_id IS NULL";
        } else {
            $sql .= " WHERE m.entreprise_id = :id";
        }
    }
    $sql .= " ORDER BY m.date_creation DESC";

    if ($entreprise_id !== null) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $entreprise_id]);
    } else {
        $stmt = $pdo->query($sql);
    }
    return $stmt->fetchAll();
}

// Vérifie si l'entreprise connectée est un admin (reçoit les messages du support).
function est_admin(PDO $pdo): bool
{
    if (!est_connecte()) {
        return false;
    }
    $stmt = $pdo->prepare('SELECT role FROM entreprises WHERE id_entreprise = :id');
    $stmt->execute([':id' => $_SESSION['entreprise_id']]);
    $row = $stmt->fetch();
    return ($row['role'] ?? 'entreprise') === 'admin';
}
