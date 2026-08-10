<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/security.php';
session_start_secure();
require_once __DIR__ . '/config/database.php';

$erreurs = [];
$succes  = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifier_csrf()) {
        $erreurs[] = 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
    } else {
        $nom    = post('nom');
        $email  = post('email');
        $sujet  = post('sujet');
        $message = post('message');

        if (empty($nom))    { $erreurs[] = 'Votre nom est obligatoire.'; }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $erreurs[] = 'Adresse e-mail invalide.'; }
        if (empty($sujet))  { $erreurs[] = 'Le sujet est obligatoire.'; }
        if (empty($message) || strlen($message) < 10) { $erreurs[] = 'Le message doit contenir au moins 10 caractères.'; }

        if (empty($erreurs)) {
            $stmt = $pdo->prepare(
                'INSERT INTO messages (nom, email, sujet, message)
                 VALUES (:nom, :email, :sujet, :message)'
            );
            $stmt->execute([
                ':nom'    => $nom,
                ':email'  => $email,
                ':sujet'  => $sujet,
                ':message' => $message,
            ]);
            $succes = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="login/css/conect.css">
    <style>
        form { max-width: 700px; margin: 40px auto; padding: 40px; border: 2px solid #446590; border-radius: 20px; }
        .champ { margin-bottom: 20px; }
        .champ label { display: block; margin-bottom: 6px; font-weight: 500; color: #446590; }
        .alertes { max-width: 700px; margin: 20px auto; }
        @media (max-width: 768px) { form { width: 92%; padding: 25px; } }
    </style>
</head>
<body>
  <script src="js/theme.js"></script>
  <header>
    <div class="nom">
        <img src="image/logo.jpg" alt="Logo CapJob&Help">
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

<div class="alertes">
  <?php if ($succes): ?>
    <div style="background:#d1e7dd; color:#0a3622; border:1px solid #a3cfbb; border-radius:8px; padding:15px;">
      <strong><i class="fas fa-check-circle"></i> Message envoyé !</strong> Nous vous répondrons rapidement.
    </div>
  <?php endif; ?>

  <?php if (!empty($erreurs)): ?>
    <div style="background:#f8d7da; color:#842029; border:1px solid #f5c2c7; border-radius:8px; padding:15px;">
      <strong>Attention :</strong>
      <ul style="margin:10px 0 0 20px;">
        <?php foreach ($erreurs as $err): ?>
          <li><?= e($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>
</div>

<form method="post" action="">
  <?= csrf_field() ?>
  <h1 style="color:#446590; text-align:center;">Contact et assistance</h1>
  <p style="text-align:center; color:#6c757d;">Une question, une demande d'aide ? Écrivez-nous.</p>
  <br>

  <div class="champ">
    <label for="nom"><i class="fas fa-user"></i> Nom</label>
    <input type="text" class="form-control" id="nom" name="nom" placeholder="Votre nom" required>
  </div>

  <div class="champ">
    <label for="email"><i class="fas fa-envelope"></i> Email</label>
    <input type="email" class="form-control" id="email" name="email" placeholder="name@gmail.com" required>
  </div>

  <div class="champ">
    <label for="sujet"><i class="fas fa-tag"></i> Sujet</label>
    <input type="text" class="form-control" id="sujet" name="sujet" placeholder="Objet de votre message" required>
  </div>

  <div class="champ">
    <label for="message"><i class="fas fa-align-left"></i> Message</label>
    <textarea class="form-control" id="message" name="message" placeholder="Votre message..." rows="5" required></textarea>
  </div>

  <button type="submit" class="btn btn-primary w-100 py-2"><i class="fas fa-paper-plane"></i> Envoyer</button>
  <div style="text-align:center; margin-top:15px;">
    <a href="client/Page_principal.php"><i class="fas fa-arrow-left"></i> Retour au site</a>
  </div>
</form>

</body>
</html>
