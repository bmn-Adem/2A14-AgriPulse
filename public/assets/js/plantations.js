(function () {
    'use strict';

    const MOIS = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

    function dansFenetre(m, debut, fin) {
        return debut <= fin ? (m >= debut && m <= fin) : (m >= debut || m <= fin);
    }

    function messagePour(champ) {
        const v = champ.validity;
        if (v.valueMissing) { return 'Ce champ est obligatoire.'; }
        if (v.patternMismatch) { return champ.dataset.msgPattern || 'Format invalide.'; }
        if (v.tooShort) { return `Au moins ${champ.minLength} caractères.`; }
        if (v.rangeUnderflow) { return `La valeur minimale est ${champ.min}.`; }
        if (v.rangeOverflow) { return champ.type === 'date' ? 'Date trop éloignée dans le futur (max 60 jours).' : `La valeur maximale est ${champ.max}.`; }
        if (v.stepMismatch) { return 'Valeur non autorisée (vérifiez les décimales).'; }
        if (v.customError) { return champ.validationMessage; }
        return champ.validationMessage;
    }

    function afficher(champ) {
        const conteneur = champ.closest('[class*="col-"]') || champ.parentElement;
        const zone = conteneur.querySelector('.invalid-feedback');
        const valide = champ.checkValidity();
        champ.classList.toggle('is-invalid', !valide);
        champ.classList.toggle('is-valid', valide && champ.value !== '');
        if (zone) {
            zone.textContent = valide ? '' : messagePour(champ);
            zone.classList.toggle('d-block', !valide);
        }
        return valide;
    }

    function regleSemis(form) {
        const variete = form.querySelector('#variete_id');
        const date = form.querySelector('#date_semis');
        const apercu = form.querySelector('#apercu-recolte');
        const aide = form.querySelector('#aide-variete');
        if (!variete || !date) { return; }

        const opt = variete.options[variete.selectedIndex];
        date.setCustomValidity('');

        if (opt && opt.value) {
            aide.innerHTML = `Semis autorisé : <strong>${opt.dataset.periode}</strong> · cycle de ${opt.dataset.cycle} jours.`;
        } else {
            aide.textContent = 'Le calendrier de semis de la variété s\'affichera ici.';
        }

        if (opt && opt.value && date.value) {
            const mois = parseInt(date.value.slice(5, 7), 10);
            const debut = parseInt(opt.dataset.moisDebut, 10);
            const fin = parseInt(opt.dataset.moisFin, 10);
            if (!dansFenetre(mois, debut, fin)) {
                date.setCustomValidity(`Hors calendrier : cette variété se sème de ${MOIS[debut]} à ${MOIS[fin]} (vous avez choisi ${MOIS[mois]}).`);
            }
            const recolte = new Date(date.value + 'T00:00:00');
            recolte.setDate(recolte.getDate() + parseInt(opt.dataset.cycle, 10));
            apercu.textContent = recolte.toLocaleDateString('fr-FR', { day: '2-digit', month: 'long', year: 'numeric' });
        } else if (apercu) {
            apercu.textContent = '—';
        }
    }

    function apercuCalendrier(form) {
        const zone = form.querySelector('#calendrier-apercu');
        const debut = parseInt((form.querySelector('#mois_semis_debut') || {}).value, 10);
        const fin = parseInt((form.querySelector('#mois_semis_fin') || {}).value, 10);
        if (!zone) { return; }
        if (!debut || !fin) { zone.innerHTML = ''; return; }
        let html = '<div class="small fw-semibold mb-1">Aperçu de la fenêtre de semis</div><div class="calendrier">';
        for (let m = 1; m <= 12; m++) {
            html += `<span class="${dansFenetre(m, debut, fin) ? 'on' : ''}">${MOIS[m].charAt(0).toUpperCase()}</span>`;
        }
        zone.innerHTML = html + '</div>';
    }

    document.querySelectorAll('form.js-form-plantation').forEach((form) => {
        const champs = form.querySelectorAll('input:not([type=hidden]), select, textarea');

        const maj = (champ) => {
            regleSemis(form);
            apercuCalendrier(form);
            if (champ) { afficher(champ); }
            const date = form.querySelector('#date_semis');
            if (date && date.value && champ && champ.id === 'variete_id') { afficher(date); }
        };

        champs.forEach((champ) => {
            champ.addEventListener('input', () => maj(champ));
            champ.addEventListener('change', () => maj(champ));
        });

        form.addEventListener('submit', (event) => {
            regleSemis(form);
            let ok = true;
            champs.forEach((champ) => { if (!afficher(champ)) { ok = false; } });
            if (!ok) {
                event.preventDefault();
                const premier = form.querySelector('.is-invalid');
                if (premier) { premier.focus(); premier.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
            }
        });

        maj(null);
    });
})();
