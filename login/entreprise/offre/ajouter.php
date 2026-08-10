<?php
require_once __DIR__ . '/../../../includes/functions.php';
require_once __DIR__ . '/../../../includes/security.php';
session_start_secure();
exiger_connexion();
require_once __DIR__ . '/../../../config/database.php';

$erreurs = [];
$succes  = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifier_csrf()) {
        $erreurs[] = 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
    } else {
        $poste       = post('poste');
        $handicap    = post('handicap');
        $description = post('description');

        if (empty($poste))    { $erreurs[] = 'Le poste est obligatoire.'; }
        if (!in_array($handicap, ['moteur', 'visuel', 'auditif', 'cognitif'], true)) {
            $erreurs[] = 'Veuillez choisir un type de handicap valide.';
        }
        if (empty($description)) { $erreurs[] = 'La description est obligatoire.'; }

        if (empty($erreurs)) {
            $stmt = $pdo->prepare(
                'INSERT INTO offres (entreprise_id, poste, handicap, description)
                 VALUES (:eid, :poste, :handicap, :description)'
            );
            $stmt->execute([
                ':eid'         => $_SESSION['entreprise_id'],
                ':poste'       => $poste,
                ':handicap'    => $handicap,
                ':description' => $description,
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
    <title>Ajouter une offre</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../../css/style.css">
    <link rel="stylesheet" href="../../css/conect.css">
    <style>
        form {
            max-width: 1000px;
            width: 90%;
            margin: 10px auto;
            padding: 50px;
            border-radius: 20px;
        }
        hr { max-width: 300px; text-align: center; }
        select.form-control { height: auto; padding: 12px 15px; }
        .champ { margin-bottom: 20px; }
        .champ label { display: block; margin-bottom: 6px; font-weight: 500; }
        @media (max-width: 768px) {
            form { margin-left: 0; width: 92%; padding: 25px; margin-top: 20px; }
        }
    </style>
</head>
<body>
  <script src="../../../js/theme.js"></script>
  <header>
    <div class="nom">
        <img src="../../img/logo.jpg" alt="Logo CapJob&Help">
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

<div class="contenu">
  <div style="margin:15px auto; max-width:1000px; width:90%;">
    <a href="../dashboard.php"><button class="btn btn-outline-secondary"><i class="fas fa-arrow-left"></i> Retour au tableau de bord</button></a>
  </div>

  <?php if ($succes): ?>
    <div style="margin:15px auto; max-width:1000px; width:90%; background:#d1e7dd; color:#0a3622; border:1px solid #a3cfbb; border-radius:8px; padding:15px;">
      <strong><i class="fas fa-check-circle"></i> Offre publiée avec succès !</strong>
      <a href="../dashboard.php"> Voir mes offres</a>
    </div>
  <?php endif; ?>

  <?php if (!empty($erreurs)): ?>
    <div style="margin:15px auto; max-width:1000px; width:90%; background:#f8d7da; color:#842029; border:1px solid #f5c2c7; border-radius:8px; padding:15px;">
      <strong>Attention :</strong>
      <ul style="margin:10px 0 0 20px;">
        <?php foreach ($erreurs as $err): ?>
          <li><?= e($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="post" action="">
    <?= csrf_field() ?>
    <h1>Ajouter une offre</h1>
    <br>

    <div class="champ">
      <label for="poste"><i class="fas fa-briefcase"></i> Poste</label>
      <input type="text" class="form-control" id="poste" name="poste" placeholder="Ex : Développeur Web" required>
    </div>

    <div class="champ">
      <label for="handicap"><i class="fas fa-wheelchair"></i> Handicap</label>
      <select class="form-control" id="handicap" name="handicap" required>
        <option value="" selected disabled>Choisissez un type de handicap</option>
        <option value="moteur">Mobilité réduite</option>
        <option value="visuel">Malvoyants</option>
        <option value="auditif">Sourds et malentendants</option>
        <option value="cognitif">Troubles cognitifs</option>
      </select>
    </div>

    <div class="champ">
      <label for="description"><i class="fas fa-align-left"></i> Description</label>
      <textarea class="form-control" placeholder="Décrivez le poste et son accessibilité" id="description" name="description" required></textarea>
    </div>

    <button class="btn btn-primary w-100 py-2" type="submit"><i class="fas fa-paper-plane"></i> Soumettre</button>
    <hr>
  </form>
</div>

</body>
</html>
