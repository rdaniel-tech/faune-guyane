// Carte interactive : affiche un panneau quand on survole, touche ou choisit une zone.
// Sans JavaScript, chaque zone reste un simple lien vers sa page.
(function () {
    var racine = document.querySelector('[data-carte]');
    if (!racine) {
        return;
    }
    racine.className += ' avec-js';

    var panneaux = racine.querySelectorAll('[data-panneau]');
    var cibles = racine.querySelectorAll('svg [data-cle]');
    var choix = racine.querySelectorAll('[data-voir]');
    var boutons = racine.querySelectorAll('[data-mode-bouton]');
    var barre = racine.querySelector('.carte-barre');
    var mode = 'milieux';
    var epingle = '';

    if (barre) {
        barre.hidden = false;
    }

    function afficher(cle) {
        var trouve = false;
        for (var i = 0; i < panneaux.length; i++) {
            var oui = panneaux[i].getAttribute('data-panneau') === cle;
            panneaux[i].hidden = !oui;
            if (oui) {
                trouve = true;
            }
        }
        if (!trouve && cle !== 'intro-' + mode) {
            afficher('intro-' + mode);
        }
    }

    function marquer() {
        for (var i = 0; i < cibles.length; i++) {
            var actif = epingle !== '' && cibles[i].getAttribute('data-cle') === epingle;
            if (actif) {
                cibles[i].setAttribute('class', (cibles[i].getAttribute('class') || '') + ' choisi');
            } else {
                cibles[i].setAttribute('class', (cibles[i].getAttribute('class') || '').replace(/\s*choisi/g, ''));
            }
        }
    }

    function repos() {
        afficher(epingle !== '' ? epingle : 'intro-' + mode);
    }

    function choisir(cle) {
        epingle = cle;
        marquer();
        afficher(cle);
        if (window.innerWidth < 900) {
            var panneau = racine.querySelector('.carte-panneau');
            var calme = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (panneau && panneau.scrollIntoView) {
                panneau.scrollIntoView({ block: 'nearest', behavior: calme ? 'auto' : 'smooth' });
            }
        }
    }

    function brancher(element) {
        var cle = element.getAttribute('data-cle');
        element.addEventListener('mouseenter', function () { afficher(cle); });
        element.addEventListener('focus', function () { afficher(cle); });
        element.addEventListener('mouseleave', repos);
        element.addEventListener('blur', repos);
        element.addEventListener('click', function (e) {
            e.preventDefault();
            choisir(cle);
        });
    }

    for (var i = 0; i < cibles.length; i++) {
        brancher(cibles[i]);
    }
    for (var j = 0; j < choix.length; j++) {
        (function (bouton) {
            bouton.addEventListener('click', function () { choisir(bouton.getAttribute('data-voir')); });
        })(choix[j]);
    }

    function changerMode(nouveau) {
        mode = nouveau;
        epingle = '';
        racine.setAttribute('data-mode', mode);
        for (var k = 0; k < boutons.length; k++) {
            boutons[k].setAttribute('aria-pressed', boutons[k].getAttribute('data-mode-bouton') === mode ? 'true' : 'false');
        }
        // Seuls les éléments de la couche visible restent accessibles au clavier
        for (var m = 0; m < cibles.length; m++) {
            var estCommune = cibles[m].getAttribute('data-cle').charAt(0) === 'c';
            cibles[m].setAttribute('tabindex', (estCommune === (mode === 'communes')) ? '0' : '-1');
        }
        marquer();
        afficher('intro-' + mode);
    }
    for (var b = 0; b < boutons.length; b++) {
        (function (bouton) {
            bouton.addEventListener('click', function () { changerMode(bouton.getAttribute('data-mode-bouton')); });
        })(boutons[b]);
    }

    // Cliquer à côté d'une zone, ou appuyer sur Échap, remet le panneau d'accueil
    var fonds = racine.querySelectorAll('[data-fond]');
    for (var f = 0; f < fonds.length; f++) {
        fonds[f].addEventListener('click', function () { epingle = ''; marquer(); afficher('intro-' + mode); });
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            epingle = '';
            marquer();
            afficher('intro-' + mode);
        }
    });

    changerMode('milieux');
})();
