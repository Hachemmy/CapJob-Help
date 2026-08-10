/* ============================================================
   Mode sombre / clair — partagé par toutes les pages.
   Le choix est mémorisé dans localStorage et réappliqué à
   chaque chargement de page (classe .active sur <body>).
   Charger juste après l'ouverture de <body>.
   ============================================================ */
(function () {
    'use strict';
    var CLEF = 'capjob_theme';

    function lire() {
        try {
            return localStorage.getItem(CLEF);
        } catch (e) {
            return null;
        }
    }

    function ecrire(sombre) {
        try {
            localStorage.setItem(CLEF, sombre ? 'sombre' : 'clair');
        } catch (e) { /* stockage indisponible : on ignore */ }
    }

    function syncCheckbox(sombre) {
        document.querySelectorAll('.cbox').forEach(function (cb) { cb.checked = sombre; });
    }

    // Applique immédiatement le thème sauvegardé (évite le flash clair).
    function appliquer() {
        if (!document.body) { return; }
        var sombre = lire() === 'sombre';
        document.body.classList.toggle('active', sombre);
        // Bascule aussi les composants Bootstrap (formulaires, boutons…).
        document.documentElement.setAttribute('data-bs-theme', sombre ? 'dark' : 'light');
        syncCheckbox(sombre);
    }

    appliquer();

    window.dark = function () {
        if (!document.body) { return; }
        var sombre = !document.body.classList.contains('active');
        document.body.classList.toggle('active', sombre);
        document.documentElement.setAttribute('data-bs-theme', sombre ? 'dark' : 'light');
        syncCheckbox(sombre);
        ecrire(sombre);
    };

    // Choisit la meilleure voix française disponible sur l'appareil.
    // Retourne null si aucune voix fr n'est trouvée (repli sur le défaut).
    // Priorité : voix féminines françaises, en commençant par les naturelles.
    window.choisirVoixFrancaise = function () {
        if (!('speechSynthesis' in window)) { return null; }
        var voix = window.speechSynthesis.getVoices().filter(function (v) {
            return v.lang && v.lang.toLowerCase().indexOf('fr') === 0;
        });
        if (voix.length === 0) { return null; }
        var feminines = [
            'google français', 'denise', 'coralie', 'cecile', 'cecilia',
            'hortense', 'gabrielle', 'julie', 'michelle', 'amelie',
            'audrey', 'marie', 'virginie', 'stephanie', 'natural',
            'neural', 'online', 'french'
        ];
        for (var i = 0; i < feminines.length; i++) {
            var trouve = voix.find(function (v) {
                return v.name.toLowerCase().indexOf(feminines[i]) !== -1;
            });
            if (trouve) { return trouve; }
        }
        return voix[0];
    };

    // Précharge les voix dès le chargement (sans ça, Chrome renvoie une
    // liste vide au premier appel et choisit une voix robotique).
    if ('speechSynthesis' in window) { window.speechSynthesis.getVoices(); }
})();
