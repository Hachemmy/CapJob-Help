<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/security.php';
session_start_secure();
require_once __DIR__ . '/../../config/database.php';

if (est_connecte()) {
    redirect('dashboard.php');
}

$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verifier_csrf()) {
    $erreurs[] = 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
}

// ---------- TRAITEMENT INSCRIPTION ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'register' && empty($erreurs)) {
    $nom     = post('nom');
    $contact = post('contact');
    $email   = post('email');
    $adresse = post('adresse');
    $mdp     = post('mot_de_passe');
    $mdp2    = post('mot_de_passe2');

    if (empty($nom))     { $erreurs[] = 'Le nom de l\'entreprise est obligatoire.'; }
    if (empty($contact)) { $erreurs[] = 'Le contact est obligatoire.'; }
    if (empty($adresse)) { $erreurs[] = 'L\'adresse est obligatoire.'; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $erreurs[] = 'Adresse e-mail invalide.'; }
    if (empty($mdp) || strlen($mdp) < 8 || !preg_match('/[A-Za-z]/', $mdp) || !preg_match('/[0-9]/', $mdp)) {
        $erreurs[] = 'Le mot de passe doit contenir au moins 8 caractères, des lettres et des chiffres.';
    }
    if ($mdp !== $mdp2)  { $erreurs[] = 'La confirmation du mot de passe ne correspond pas.'; }

    if (empty($erreurs)) {
        $stmt = $pdo->prepare('SELECT id_entreprise FROM entreprises WHERE email = :email');
        $stmt->execute([':email' => $email]);
        if ($stmt->fetch()) {
            $erreurs[] = 'Un compte existe déjà avec cette adresse e-mail.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO entreprises (nom, contact, email, adresse, mot_de_passe)
                 VALUES (:nom, :contact, :email, :adresse, :mdp)'
            );
            $stmt->execute([
                ':nom'     => $nom,
                ':contact' => $contact,
                ':email'   => $email,
                ':adresse' => $adresse,
                ':mdp'     => password_hash($mdp, PASSWORD_BCRYPT),
            ]);
            session_regenerate_id(true);
            $_SESSION['entreprise_id']  = (int) $pdo->lastInsertId();
            $_SESSION['entreprise_nom'] = $nom;

            if (isset($_POST['remember']) && $_POST['remember'] === 'on') {
                remember_me($_SESSION['entreprise_id']);
            }
            redirect('dashboard.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entreprise — Créer un compte</title>
    <link rel="stylesheet" href="../css/conect.css">
    <link rel="stylesheet" href="../../css/style.css">
    <style>
        .auth-lien { text-align: center; margin-top: 10px; }
        .content { justify-content: center; padding: 20px; }
        form.needs-validation { width: 100%; max-width: 560px; margin: 0 auto; }
        @media (max-width: 768px) {
            .content { flex-direction: column; align-items: center; padding: 10px; }
            form { margin-left: 0; margin-top: 20px; width: 92%; max-width: 440px; }
            .premier { width: 100%; display: flex; flex-direction: column; justify-content: center; }
        }
        @media (max-width: 480px) {
            .form-control { font-size: 16px; }
            .row { --bs-gutter-x: 0; }
            .btn-success, .auth-lien { width: 100%; }
        }
    </style>
</head>
<body>
  <script src="../../js/theme.js"></script>
  <header>
    <div class="nom">
        <img src="../img/logo.jpg" alt="Logo CapJob&Help">
        <h1>CapJob<span>&</span>Help</h1>
    </div>
    <div class="dark">
        <p>Mode nuit</p>
        <div class="check_box">
            <input type="checkbox" class="cbox" onclick="dark()">
            <div class="stl"></div>
        </div>
    </div>
  </header>

  <div style="padding: 12px 24px;">
    <a href="loginEntreprise.php" class="btn btn-outline-secondary">&#8592; Retour à la connexion</a>
  </div>

<?php if (!empty($erreurs)): ?>
    <div class="auth-alerte" style="background:#f8d7da; color:#842029;
                border:1px solid #f5c2c7; border-radius:8px; padding:15px;">
        <strong>Attention :</strong>
        <ul style="margin:10px 0 0 20px;">
            <?php foreach ($erreurs as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="content">
  <div class="premier">
    <form class="needs-validation" method="post" action="inscriptionEntreprise.php" novalidate>
      <input type="hidden" name="action" value="register">
      <?= csrf_field() ?>
      <h1 class="mb-3">Créer un compte</h1>
      <div class="row">
        <div class="mb-3">
          <label for="firstName">Nom</label>
          <input type="text" class="form-control" id="firstName" name="nom" placeholder="nom de l'entreprise" required>
        </div>
      </div>
      <div class="mb-3">
        <label for="contact">Contact</label>
        <div class="input-group">
          <input type="text" class="form-control" id="contact" name="contact" placeholder="Contact" required>
        </div>
      </div>
      <div class="mb-3">
        <label for="email">Email</label>
        <input type="email" class="form-control" id="email" name="email" placeholder="name@gmail.com" required>
      </div>
      <div class="mb-3">
        <label for="address">Adresse</label>
        <input type="text" class="form-control" id="address" name="adresse" placeholder="Adresse (lieu)" required>
      </div>
      <div class="mb-3">
        <label for="mot_de_passe">Mot de passe</label>
        <input type="password" class="form-control" id="mot_de_passe" name="mot_de_passe" placeholder="8 caractères minimum (lettres + chiffres)" required>
      </div>
      <div class="mb-3">
        <label for="mot_de_passe2">Confirmer le mot de passe</label>
        <input type="password" class="form-control" id="mot_de_passe2" name="mot_de_passe2" placeholder="Retapez le mot de passe" required>
      </div>
      <button type="submit" class="btn btn-success" id="success">Créer le compte</button>
      <p class="auth-lien">Déjà un compte ? <a href="loginEntreprise.php">Se connecter</a></p>
    </form>
  </div>
  </div>
</body>
</html>
