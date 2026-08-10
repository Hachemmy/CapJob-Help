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
})();
