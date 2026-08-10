<?php
require_once __DIR__ . '/../includes/functions.php';
session_start_secure();
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="css/conect.css">
  <link rel="stylesheet" href="../css/style.css">
  <title>Identité</title>
  <style>
    @media (max-width: 768px) {
      .contenu h1.display-5, .contenu .lead { font-size: 2rem !important; }
      .d-grid { flex-wrap: wrap; justify-content: center; }
    }
  </style>
</head>

<body>
  <script src="../js/theme.js"></script>
  <header>
    <div class="nom">
      <img src="img/logo.jpg" alt="Logo CapJob&Help">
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
    <a href="../index.php" class="btn btn-outline-secondary">&#8592; Retour à l'accueil</a>
  </div>
  <div class="px-4 py-5 my-5 text-center" style="margin-top:20px" onclick="lire()">
    <img class="d-block mx-auto mb-4" src="img/logo.jpg" alt="Logo CapJob&Help" width="72" height="72" style="border-radius: 50%;">
    <div class="contenu">
      <h1 class="display-5 fw-bold" style="font-size: 70px;">Votre identité</h1>

      <div class="col-lg-6 mx-auto" style="font-size: 70px;">
        <p class="lead mb-4">Cette fonctionnalité permet de vous distinguer des autres. Soit vous êtes <strong> Un
            Client</strong>, soit vous êtes <strong>Une Entreprise.</strong></p>
      </div>
    </div>
  </div>
  <div class="d-grid gap-2 d-sm-flex justify-content-sm-center">
    <a href="entreprise/loginEntreprise.php"><button type="button"
        class="btn btn-outline-primary btn-lg px-4">Entreprise</button>
    </a>
    <a href="../client/Page_principal.php">
      <button type="button" class="btn btn-outline-dark btn-lg px-5">Client</button>
    </a>
  </div>
  <script>
    function lire() {
      let synth = window.speechSynthesis;
      let utterance = new SpeechSynthesisUtterance("Cette fonctionnalité permet de vous distinguer des autres. Soit vous êtes Un Client ou vous êtes une entreprise. Pour pouvoir continuer, appuyer la touche espace. Et pour revenir à la page précédente, maintenir sur la touche échappe.");
      utterance.lang = "fr-FR";
      synth.speak(utterance);
    }
    window.addEventListener('keydown', (event) => {
      if (event.keyCode === 32) {
        location.href = "../client/Page_principal.php";
      }
      else if (event.keyCode === 27) {
        location.href = "../index.php";
      }
    })
  </script>
</body>

</html>
