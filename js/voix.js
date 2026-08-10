/* ============================================================
   Voix de synthèse CapJob&Help
   Utilise la voix Google Translate (français, féminine, naturelle)
   via un lecteur audio. Identique sur tous les navigateurs.
   Repli automatique sur la synthèse vocale du navigateur si
   l'autoplay audio est bloqué.
   ============================================================ */
(function () {
    'use strict';

    function decouper(texte, max) {
        max = max || 150;
        var morceaux = [];
        var reste = texte.replace(/\s+/g, ' ').trim();
        while (reste.length > max) {
            var coupe = reste.lastIndexOf(' ', max);
            if (coupe < max / 2) { coupe = max; }
            morceaux.push(reste.slice(0, coupe));
            reste = reste.slice(coupe).replace(/^\s+/, '');
        }
        if (reste.length > 0) { morceaux.push(reste); }
        return morceaux;
    }

    function fallback(texte) {
        if (!('speechSynthesis' in window)) { return; }
        var u = new SpeechSynthesisUtterance(texte);
        u.lang = 'fr-FR';
        var v = window.choisirVoixFrancaise ? window.choisirVoixFrancaise() : null;
        if (v) { u.voice = v; }
        window.speechSynthesis.speak(u);
    }

    window.arreterVoix = function () {
        if (window._voixAudio) {
            window._voixAudio.pause();
            window._voixAudio = null;
        }
        if ('speechSynthesis' in window) { window.speechSynthesis.cancel(); }
    };

    window.parlerTexte = function (texte) {
        if (!texte) { return; }
        window.arreterVoix();
        var morceaux = decouper(texte);
        if (morceaux.length === 0) { return; }

        var repli = false;
        var i = 0;

        function suivant() {
            if (repli) { return; }
            if (i >= morceaux.length) { window._voixAudio = null; return; }
            var url = 'https://translate.google.com/translate_tts?ie=UTF-8&client=tw-ob&tl=fr&q='
                + encodeURIComponent(morceaux[i]);
            i++;
            var audio = new Audio(url);
            window._voixAudio = audio;
            audio.addEventListener('ended', suivant);
            audio.addEventListener('error', function () { suivant(); });
            var p = audio.play();
            if (p && p.catch) {
                p.catch(function () {
                    repli = true;
                    window._voixAudio = null;
                    fallback(texte);
                });
            }
        }

        suivant();
    };
})();
