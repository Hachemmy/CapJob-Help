<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security.php';
session_start_secure();
require_once __DIR__ . '/../config/database.php';

$q        = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$handicap = isset($_GET['handicap']) ? trim((string) $_GET['handicap']) : '';

$offres = rechercher_offres($pdo, $q, $handicap);

$handicaps_valides = ['moteur' => 'Mobilité réduite', 'visuel' => 'Malvoyants', 'auditif' => 'Sourds et malentendants', 'cognitif' => 'Troubles cognitifs'];

$contact_succes  = false;
$contact_erreurs = [];

// Un client contacte l'entreprise à l'origine d'une offre.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'contacter') {
    if (!verifier_csrf()) {
        $contact_erreurs[] = 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
    } else {
        $id_offre = (int) ($_POST['offre_id'] ?? 0);
        $nom      = post('nom');
        $email    = post('email');
        $message  = post('message');

        $stmt = $pdo->prepare('SELECT entreprise_id, poste FROM offres WHERE id_offre = :id');
        $stmt->execute([':id' => $id_offre]);
        $offre_cible = $stmt->fetch();

        if (!$offre_cible) {
            $contact_erreurs[] = 'Offre introuvable.';
        }
        if (empty($nom)) {
            $contact_erreurs[] = 'Votre nom est obligatoire.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $contact_erreurs[] = 'Adresse e-mail invalide.';
        }
        if (empty($message) || mb_strlen($message) < 10) {
            $contact_erreurs[] = 'Le message doit contenir au moins 10 caractères.';
        }

        if (empty($contact_erreurs)) {
            $stmt = $pdo->prepare(
                'INSERT INTO messages (nom, email, sujet, message, entreprise_id, offre_id)
                 VALUES (:nom, :email, :sujet, :message, :eid, :oid)'
            );
            $stmt->execute([
                ':nom'     => $nom,
                ':email'   => $email,
                ':sujet'   => 'Demande concernant l\'offre : ' . $offre_cible['poste'],
                ':message' => $message,
                ':eid'     => $offre_cible['entreprise_id'],
                ':oid'     => $id_offre,
            ]);
            $contact_succes = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cours et Formation</title>
    <link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css'>
    <link rel="stylesheet" href="style.css">
    <link rel="shortcut icon" href="logo.jpg" type="image/x-icon">
    <style>
        .cours, .cours2 { flex-wrap: wrap; align-content: flex-start; justify-content: center; }
        .offre { cursor: pointer; }
        .aucune { color: #6c757d; width: 100%; margin-top: 30px; }
    </style>
</head>

<body>
    <script src="../js/theme.js"></script>
    <a href="#contenu" class="skip-link"><i class="fas fa-arrow-down"></i> Aller au contenu</a>

    <main id="contenu">
        <div class="content active" id="offre">
            <header>
                <h1>Offre d'emploi</h1>
            </header>

            <form class="filtres" method="get" action="">
                <label for="q" class="visually-hidden">Rechercher une offre</label>
                <input type="text" id="q" name="q" placeholder="Rechercher un poste, une entreprise..." value="<?= e($q) ?>">
                <label for="filtre-handicap" class="visually-hidden">Filtrer par type de handicap</label>
                <select name="handicap" id="filtre-handicap">
                    <option value="">Tous les handicaps</option>
                    <?php foreach ($handicaps_valides as $val => $libelle): ?>
                        <option value="<?= e($val) ?>" <?= $handicap === $val ? 'selected' : '' ?>><?= e($libelle) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit"><i class="fas fa-search"></i> Rechercher</button>
            </form>

            <?php if ($contact_succes): ?>
                <div class="contact-alerte contact-alerte-succes" role="status">
                    <i class="fas fa-check-circle"></i> Merci ! Votre message a été transmis à
                    l'entreprise. Elle vous répondra par e-mail.
                </div>
            <?php elseif (!empty($contact_erreurs)): ?>
                <div class="contact-alerte contact-alerte-erreur" role="alert">
                    <strong>Attention :</strong>
                    <ul>
                        <?php foreach ($contact_erreurs as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (empty($offres)): ?>
                <p class="aucune">Aucune offre ne correspond à votre recherche. Essayez d'autres mots-clés !</p>
            <?php else: ?>
                <div class="cours">
                    <?php foreach ($offres as $offre): ?>
                        <div class="offre" data-type="<?= e($offre['handicap']) ?>"
                             data-poste="<?= e($offre['poste']) ?>"
                             data-description="<?= e($offre['description']) ?>"
                             data-entreprise="<?= e($offre['entreprise']) ?>"
                             data-contact="<?= e($offre['contact']) ?>"
                             tabindex="0"
                             aria-label="Offre : <?= e($offre['poste']) ?>. <?= e($offre['description']) ?>. Proposé par <?= e($offre['entreprise']) ?>. Numéro de téléphone : <?= e($offre['contact']) ?>.">
                            <span class="offre-titre"><?= e(sprintf('Offre n°%04d', $offre['id_offre'])) ?></span>
                            <p>- <?= e($offre['poste']) ?> : <br> <?= e($offre['description']) ?></p>
                            <span class="handicap-badge"><i class="fas fa-wheelchair"></i> <?= e(libelle_handicap($offre['handicap'])) ?></span>
                            <p class="entreprise"><i class="fas fa-building"></i> <?= e($offre['entreprise']) ?></p>
                            <a class="contact-entreprise" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $offre['contact'])) ?>"
                               aria-label="Appeler cette entreprise au numéro <?= e($offre['contact']) ?>">
                                <i class="fas fa-phone-alt"></i> <?= e($offre['contact']) ?>
                            </a>
                            <button type="button" class="contact-entreprise contact-offre"
                                    data-speech="Contacter l'entreprise au sujet de cette offre"
                                    onclick="basculerFormulaire(<?= (int) $offre['id_offre'] ?>)">
                                <i class="fas fa-envelope"></i> Contacter
                            </button>
                            <form class="contact-form" id="contact-<?= (int) $offre['id_offre'] ?>" method="post" action="" hidden>
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="contacter">
                                <input type="hidden" name="offre_id" value="<?= (int) $offre['id_offre'] ?>">
                                <label for="contact-nom-<?= (int) $offre['id_offre'] ?>">Votre nom</label>
                                <input type="text" id="contact-nom-<?= (int) $offre['id_offre'] ?>" name="nom" placeholder="Votre nom" required>
                                <label for="contact-email-<?= (int) $offre['id_offre'] ?>">Votre e-mail</label>
                                <input type="email" id="contact-email-<?= (int) $offre['id_offre'] ?>" name="email" placeholder="nom@gmail.com" required>
                                <label for="contact-message-<?= (int) $offre['id_offre'] ?>">Message</label>
                                <textarea id="contact-message-<?= (int) $offre['id_offre'] ?>" name="message" placeholder="Expliquez votre intérêt pour cette offre..." required></textarea>
                                <button type="submit" class="btn-envoyer">Envoyer ma demande</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="content" id="cours">
            <header>
                <h1>Cours</h1>
            </header>
            <p class="titre">Découvrez des informations sur les cours et formations accessibles,
                permettant aux personnes handicapées de participer à des activités adaptées à leurs besoins.</p>
            <div class="cours">
                <div class="music"><span><i class="fas fa-music"></i></span>Cours de musique <p>
                        Sessions de musique adaptées, y compris l'apprentissage d'un instrument
                    </p>
                </div>
                <div class="langue"><span><i class="fas fa-sign-language"></i></span>Apprentissage de la langue de signe <p>
                        Formation pour faciliter la communication des personnes sourdes.
                    </p>
                </div>
                <div class="sante"><span><i class="fas fa-heartbeat"></i></span>Education à la santé <p>
                        Sensibilisation aux pratiques de santé et prévention adaptées
                    </p>
                </div>
                <div class="cuisine"><span><i class="fas fa-utensils"></i></span>Cuisine accessible <p>
                        Ateliers de cuisine adaptés aux besoins des personnes handicapées.
                    </p>
                </div>
                <div class="social">
                    <span><i class="fas fa-handshake"></i></span>Formations — Domaine social <p>
                        Cours et formations accessibles pour les personnes handicapées dans le domaine de la société.
                    </p>
                    <a class="cours-lien" href="#formations-sociales">Voir les formations</a>
                </div>
            </div>
            <div id="formations-sociales" class="formations-block">
                <h2>Formations du domaine social</h2>
                <ul>
                    <li>Accompagnement et aide aux personnes handicapées</li>
                    <li>Travail social et inclusion communautaire</li>
                    <li>Éducation inclusive à l'école</li>
                    <li>Insertion professionnelle et accès à l'emploi</li>
                    <li>Soutien aux familles et vie en société</li>
                </ul>
                <p>Pour vous inscrire ou être accompagné, contactez notre équipe via la section « Contact et Assistance ».</p>
            </div>
        </div>
        <div class="content" id="activity">
            <header>
                <h1>Activité et Loisirs</h1>
            </header>
            <div class="cours">
                <div class="music"><span><i class="fas fa-coffee"></i></span>Cafés et rencontres communautaires <p>
                        Espaces de socialisation et d'échanges pour les personnes handicapées.
                    </p>
                </div>
                <div class="langue"><span><i class="fas fa-hiking"></i></span>Randonnée accessible <p>
                        Activités de randonnée adaptées aux personnes à mobilité réduite.
                    </p>
                </div>
                <div class="sante"><span><i class="fas fa-basketball-ball"></i></span>Sports adaptés en fauteuil roulant <p>
                        Pratique de sports inclusifs pour les personnes en fauteuil roulant.
                    </p>
                </div>
                <div class="cuisine"><span><i class="fas fa-palette"></i></span>Art et peinture accessible <p>
                        Ateliers artistiques et de peinture adaptés aux personnes handicapées.
                    </p>
                </div>
            </div>
        </div>
        <div class="content" id="contact">
            <header>
                <h1>Contact et Assistance</h1>
            </header>
            <div class="cours">
                <div class="music"><span><i class="fas fa-phone-alt"></i></span>Assistance Téléphonique <p>Numéro: <a class="contact-lien" href="tel:+261386465898">+261 38 64 65 898</a></p>
                </div>
                <div class="langue"><span><i class="fas fa-question-circle"></i></span>Où trouver des activités adaptées <p>
                        Nous vous fournissons des informations sur les activités et lieux accessibles près de chez vous.
                    </p>
                </div>
                <div class="sante"><span><i class="fas fa-envelope"></i></span>Email <p> <a class="contact-lien" href="mailto:hachejoven@gmail.com">hachejoven@gmail.com</a></p>
                </div>
                <div class="cuisine"><span><i class="fas fa-home"></i></span>Visite en personne <p>
                        Contactez-nous pour connaître les endroits accessibles à visiter.
                    </p>
                </div>
            </div>
            <div style="margin:20px auto 0; width:100%; text-align:center;">
                <a href="../contact.php"><button><i class="fas fa-paper-plane"></i> Écrire au support</button></a>
            </div>
        </div>
        <div class="content" id="acces">
            <header>
                <h1>Accessibilité et Aides</h1>
            </header>
            <div class="cours">
                <div class="music"><span><i class="fas fa-globe"></i></span>Accessibilité du site web <p>
                        Nous avons conçu notre site pour être accessible à tous, avec des fonctionnalités telles que la
                        navigation vocale,
                        les sous-titres et une interface simplifiée.
                    </p>
                </div>
                <div class="langue"><span><i class="fas fa-universal-access"></i></span>Accès aux activités adaptées <p>
                        Découvrez des lieux accessibles pour pratiquer des activités adaptées à vos besoins.
                    </p>
                </div>
                <div class="sante"><span><i class="fas fa-bus"></i></span>Service de transport accessible <p>
                        Renseignez-vous sur les options de transport adaptées pour vous rendre aux lieux d'activités
                    </p>
                </div>
                <div class="cuisine"><span><i class="fas fa-blind"></i></span>Assistance à la mobilité <p>
                        Si vous avez besoin d'aide pour vous déplacer dans certains endroits,
                        des services d'accompagnement sont disponibles
                    </p>
                </div>
            </div>
        </div>
        <div id="nav-bar" role="navigation" aria-label="Navigation principale">
            <input id="nav-toggle" type="checkbox" />
            <div id="nav-header">
                <a id="nav-title" href="../index.php"><img src="./logo.jpg" alt="Logo" class="logo">
                    CapJob&Help</a>
                <a href="../index.php" class="nav-back" aria-label="Retour à l'accueil">
                    <i class="fas fa-arrow-left"></i><span>Retour</span>
                </a>
                <div class="dark nav-theme" title="Mode nuit / Mode clair">
                    <p>Mode nuit</p>
                    <div class="check_box">
                        <input type="checkbox" class="cbox" onclick="dark()" aria-label="Activer ou désactiver le mode nuit">
                        <div class="stl"></div>
                    </div>
                </div>
                <label for="nav-toggle" id="nav-burger" aria-label="Ouvrir ou fermer le menu">
                    <span id="nav-toggle-burger"></span>
                </label>
                <hr />
            </div>
            <div id="nav-content">
                <button type="button" class="nav-button" data-speech="Offre d emploi" onclick="showContent('offre')">
                    <i class="fas fa-briefcase"></i><span>Offre d'emploi</span>
                </button>
                <button type="button" class="nav-button" data-speech="Cours et formations" onclick="showContent('cours')">
                    <i class="fas fa-book"></i><span>Cours</span>
                </button>
                <button type="button" class="nav-button" data-speech="Activité et loisirs" onclick="showContent('activity')">
                    <i class="fas fa-gamepad"></i><span>Activité et Loisirs</span>
                </button>
                <button type="button" class="nav-button" data-speech="Contact et assistance" onclick="showContent('contact')">
                    <i class="fas fa-phone"></i><span>Contact et assistance</span>
                </button>
                <button type="button" class="nav-button" data-speech="Accessibilité et aides" onclick="showContent('acces')">
                    <i class="fas fa-wheelchair"></i><span>Accessibilité et Aides</span>
                </button>
                <button type="button" class="nav-button" data-speech="Lire la page affichée à voix haute" onclick="lirePage()">
                    <i class="fas fa-volume-up"></i><span>Lire cette page</span>
                </button>
                <button type="button" class="nav-button" onclick="couperParole()">
                    <i class="fas fa-stop"></i><span>Arrêter</span>
                </button>
            </div>
        </div>
    </main>
    <script>
        // ------------------------------------------------------------
        // Lecture vocale (fr-FR) — ne parle QUE quand le curseur
        // s'arrête sur un élément (petit délai), jamais pendant le passage.
        // ------------------------------------------------------------
        const DELAI_REPOS = 900; // ms de repos avant de parler

        function couperParole() {
            // Annule tout ce qui est en cours OU encore programmé (repos du curseur).
            document.querySelectorAll('[data-speech], .offre').forEach((el) => {
                clearTimeout(el._parle);
            });

            const synth = window.speechSynthesis;
            synth.cancel();
            if (synth.paused) synth.resume();
            synth.cancel();

            // Correctif navigateurs (Chrome) : un long énoncé peut rester bloqué ;
            // on force un second arrêt juste après pour couper définitivement.
            setTimeout(() => synth.cancel(), 60);
        }

        function parler(texte) {
            if (!texte) return;
            couperParole();
            const u = new SpeechSynthesisUtterance(texte);
            u.lang = 'fr-FR';
            u.rate = 1;
            window.speechSynthesis.speak(u);
        }

        // Éléments à lire au survol (repos) et au focus clavier.
        document.querySelectorAll('[data-speech]').forEach((el) => {
            const texte = el.getAttribute('data-speech');
            el.addEventListener('mouseenter', () => {
                clearTimeout(el._parle);
                el._parle = setTimeout(() => parler(texte), DELAI_REPOS);
            });
            el.addEventListener('mouseleave', () => clearTimeout(el._parle));
            el.addEventListener('focus', () => {
                clearTimeout(el._parle);
                el._parle = setTimeout(() => parler(texte), 300);
            });
            el.addEventListener('blur', () => clearTimeout(el._parle));
        });

        // Cartes d'offres : lecture au repos du curseur + clavier (Tab/Entrée).
        document.querySelectorAll('.offre').forEach((carte) => {
            const texte = 'Offre : ' + carte.dataset.poste + '. '
                + carte.dataset.description + '. '
                + 'Proposé par ' + carte.dataset.entreprise + '. '
                + 'Numéro de téléphone : ' + carte.dataset.contact + '.';
            carte.addEventListener('mouseenter', () => {
                clearTimeout(carte._parle);
                carte._parle = setTimeout(() => parler(texte), DELAI_REPOS);
            });
            carte.addEventListener('mouseleave', () => clearTimeout(carte._parle));
            carte.addEventListener('focus', () => {
                clearTimeout(carte._parle);
                carte._parle = setTimeout(() => parler(texte), 300);
            });
            carte.addEventListener('blur', () => clearTimeout(carte._parle));
            carte.addEventListener('keydown', (ev) => {
                if (ev.key === 'Enter' || ev.key === ' ') {
                    ev.preventDefault();
                    clearTimeout(carte._parle);
                    parler(texte);
                }
            });
        });

        // Bascule de section.
        function showContent(sectionId) {
            document.querySelectorAll('.content').forEach(c => c.classList.remove('active'));
            document.getElementById(sectionId).classList.add('active');
        }

        // Affiche / masque le formulaire "Contacter" d'une offre.
        function basculerFormulaire(idOffre) {
            const f = document.getElementById('contact-' + idOffre);
            if (f) { f.hidden = !f.hidden; }
        }

        // Lit à voix haute tout le texte de la section affichée.
        function lirePage() {
            const actif = document.querySelector('.content.active');
            if (!actif) return;
            const texte = actif.innerText.replace(/\s+/g, ' ').trim();
            parler(texte);
        }

        // Raccourcis clavier : L = lire la page, S = arrêter, M = menu.
        document.addEventListener('keydown', (ev) => {
            if (ev.altKey || ev.ctrlKey || ev.metaKey) return;
            const k = ev.key.toLowerCase();
            if (k === 'l') lirePage();
            else if (k === 's') couperParole();
            else if (k === 'm') {
                document.getElementById('nav-toggle').checked =
                    !document.getElementById('nav-toggle').checked;
                updateBurgerAria();
            }
        });

        // Annonce aux lecteurs d'écran de l'état du menu burger.
        function updateBurgerAria() {
            const ouvert = document.getElementById('nav-toggle').checked;
            document.getElementById('nav-burger').setAttribute('aria-expanded', ouvert ? 'true' : 'false');
        }
        updateBurgerAria();
        document.getElementById('nav-toggle').addEventListener('change', updateBurgerAria);
    </script>
</body>

</html>
