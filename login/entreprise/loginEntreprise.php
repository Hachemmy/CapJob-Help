<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/security.php';
session_start_secure();
require_once __DIR__ . '/../../config/database.php';

// Restaure la session depuis le cookie "se souvenir de moi".
if (!est_connecte()) {
    $id_remember = verifier_remember_me();
    if ($id_remember !== null) {
        $stmt = $pdo->prepare('SELECT id_entreprise, nom FROM entreprises WHERE id_entreprise = :id');
        $stmt->execute([':id' => $id_remember]);
        $ent = $stmt->fetch();
        if ($ent) {
            $_SESSION['entreprise_id']  = (int) $ent['id_entreprise'];
            $_SESSION['entreprise_nom'] = $ent['nom'];
        }
    }
}

if (est_connecte()) {
    redirect('dashboard.php');
}

$erreurs = [];

// Un POST sans jeton CSRF valide est rejeté.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verifier_csrf()) {
    $erreurs[] = 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
}

// ---------- TRAITEMENT CONNEXION ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login' && empty($erreurs)) {
    $email = post('email');
    $mdp   = post('mot_de_passe');

    if (empty($email) || empty($mdp)) {
        $erreurs[] = 'Veuillez remplir tous les champs.';
    } elseif (trop_de_tentatives($pdo, $email)) {
        $erreurs[] = 'Trop de tentatives échouées. Veuillez réessayer dans '
                   . BLOCAGE_MINUTES . ' minutes.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM entreprises WHERE email = :email');
        $stmt->execute([':email' => $email]);
        $ent = $stmt->fetch();

        if ($ent && password_verify($mdp, $ent['mot_de_passe'])) {
            reinitialiser_tentatives($pdo, $email);
            session_regenerate_id(true);
            $_SESSION['entreprise_id']  = (int) $ent['id_entreprise'];
            $_SESSION['entreprise_nom'] = $ent['nom'];

            if (isset($_POST['remember']) && $_POST['remember'] === 'on') {
                remember_me($_SESSION['entreprise_id']);
            }
            redirect('dashboard.php');
        } else {
            enregistrer_echec($pdo, $email);
            $erreurs[] = 'E-mail ou mot de passe incorrect.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entreprise</title>
    <link rel="stylesheet" href="../css/conect.css">
    <link rel="stylesheet" href="../../css/style.css">
    <style>
        .form-floating { position: relative; }
        .auth-alerte { max-width: 1100px; width: 90%; margin: 20px auto; }
        .content { justify-content: center; padding: 20px; }
        form.deuxieme { width: 100%; max-width: 480px; margin: 0 auto; }
        @media (max-width: 768px) {
            .content { flex-direction: column; align-items: center; padding: 10px; }
            form { margin-left: 0; margin-top: 20px; width: 92%; max-width: 420px; }
            .premier { width: 100%; display: flex; justify-content: center; }
        }
        @media (max-width: 480px) {
            form span { flex-direction: column; text-align: center; gap: 8px !important; }
            .icon { display: flex; flex-wrap: wrap; justify-content: center; gap: 16px; }
            .form-floating > input { font-size: 16px; }
            .btn-primary { width: 100%; }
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
    <a href="../interface.php" class="btn btn-outline-secondary">&#8592; Retour</a>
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
  <div>
    <form class="deuxieme" method="post" action="">
      <input type="hidden" name="action" value="login">
      <?= csrf_field() ?>
      <span style="display: flex; align-items:center; gap:10px;">
        <img src="../img/logo.jpg" alt="Logo" style="height: 70px; width: 70px; border-radius: 50%; text-align: center;">
        <h1 style="margin:0;">Entreprise</h1>
      </span>
      <br>
      <div class="form-floating">
        <input type="email" class="form-control" id="floatingInput" name="email" placeholder="Adresse e-mail" required>
        <label for="floatingInput">Email</label>
      </div>
      <br>
      <div class="form-floating">
        <input type="password" class="form-control" id="floatingPassword" name="mot_de_passe" placeholder="mot de passe" required>
        <label for="floatingPassword">Mot de passe</label>
      </div>
      <br>
      <div class="form-check text-start my-3">
        <input class="form-check-input" type="checkbox" name="remember" value="on" id="flexCheckDefault">
        <label class="form-check-label" for="flexCheckDefault">
          Souviens moi
        </label>
      </div>
      <br>
      <button type="submit" class="btn btn-primary w-100 py-2">Connexion</button>
      <br>
      <div class="icon">
        <a href="https://accounts.google.com/" aria-label="Se connecter avec Google">
          <svg version="1.1" viewBox="0 0 48 48" class="LgbsSe-Bz112c">
            <g><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"></path>
            <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"></path>
            <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"></path>
            <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"></path><path fill="none" d="M0 0h48v48H0z"></path>
            </g>
          </svg>
        </a>
        <a href="http://m.facebook.com" aria-label="Se connecter avec Facebook"><svg width="20" height="20" fill="currentColor" class="bi bi-facebook" viewBox="0 0 16 16">
          <path d="M16 8.049c0-4.446-3.582-8.05-8-8.05C3.58 0-.002 3.603-.002 8.05c0 4.017 2.926 7.347 6.75 7.951v-5.625h-2.03V8.05H6.75V6.275c0-2.017 1.195-3.131 3.022-3.131.876 0 1.791.157 1.791.157v1.98h-1.009c-.993 0-1.303.621-1.303 1.258v1.51h2.218l-.354 2.326H9.25V16c3.824-.604 6.75-3.934 6.75-7.951"></path>
        </svg></a>
        <a href="https://twitter.com/" aria-label="Se connecter avec X"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-twitter-x" viewBox="0 0 16 16">
          <path d="M12.6.75h2.454l-5.36 6.142L16 15.25h-4.937l-3.867-5.07-4.425 5.07H.316l5.733-6.57L0 .75h5.063l3.495 4.633L12.601.75Zm-.86 13.028h1.36L4.323 2.145H2.865z"></path>
        </svg></a>
      </div>
      <p class="auth-lien">Pas encore de compte ? <a href="inscriptionEntreprise.php">Créer un compte</a></p>
    </form>
  </div>
  </div>
</body>
</html>
