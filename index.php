<?php
require_once __DIR__ . '/includes/functions.php';
session_start_secure();
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/styleIndex.css">
    <link rel="shortcut icon" href="image/logo.jpg" type="image/x-icon">
    <title>CapJob&Help</title>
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
    <div class="cont" onclick="lire()">
        <div class="txt">
            <div class="wlc">
                <h1>Bienvenue sur le site <span>CapJob&Help</span></h1>
            </div>
            <p>Ce site a été conçu pour aider les personnes en situation d'handicap à s'intégrer dans la société. <br>
                N'hésitez pas à cliquer sur le bouton "suivant" pour découvrir les différentes aides qu'on peut vous
                proposer.</p>
        </div>
    </div>
    <footer>
        <button onclick="location.href='login/interface.php'"><pre>Suivant  &#10148;</pre></button>
        <div></div><div></div><div></div><div></div>
    </footer>
    <input type="text" id="lire" class="lire"
        value="Bienvenue sur le site CapJob and Help. Ce site a été conçu pour aider les personnes en situation d'handicap à s'intégrer dans la société. N'hésitez pas à cliquer sur le bouton suivant pour découvrir les différentes aides qu'on peut vous proposer. Ou cliquer sur le bouton espace pour aller à la page suivante.">
    <script>
        function lire() {
            let lire = document.getElementById('lire').value;
            let synth = window.speechSynthesis;
            let utterance = new SpeechSynthesisUtterance(lire);
            utterance.lang = 'fr-FR';
            synth.speak(utterance);
        }

        window.addEventListener('keydown', (event) => {
            if (event.keyCode === 32) {
                location.href = "login/interface.php";
            }
        });
    </script>
</body>

</html>
