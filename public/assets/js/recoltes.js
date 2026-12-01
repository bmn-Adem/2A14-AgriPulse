/**
 * public/assets/js/recoltes.js — Module 1 : Récoltes & Rendements (Adem Ben Mimoun)
 * Contrôle de saisie JavaScript en temps réel des formulaires Saison & Récolte,
 * avec un message explicatif sous chaque champ. Le contrôle PHP côté serveur
 * (RecolteController) reste la référence : ce script améliore l'expérience utilisateur.
 */
(function () {
    'use strict';

    const REGEX_LETTRES = /^[a-zA-ZÀ-ÿ\s'\-]{2,60}$/;
    const REGEX_ALPHANUM = /^[a-zA-ZÀ-ÿ0-9\s'\-]{2,80}$/;
    const RENDEMENT_MAX = 100; // t/ha (règle métier R3)
    const AUJOURDHUI = new Date().toISOString().slice(0, 10);

    function feedback(input, ok, message) {
        const group = input.closest('.form-group') || input.parentElement;
        let el = group.querySelector('.rv-feedback');
        if (!el) {
            el = document.createElement('small');
            el.className = 'rv-feedback d-block mt-1 fw-semibold';
            group.appendChild(el);
        }
        input.classList.remove('is-valid', 'is-invalid');
        if (message === '') { el.textContent = ''; return true; }
        input.classList.add(ok ? 'is-valid' : 'is-invalid');
        el.style.color = ok ? '#16A34A' : '#dc3545';
        el.textContent = (ok ? '✓ ' : '✕ ') + message;
        return ok;
    }

    function dateValide(v) {
        return /^\d{4}-\d{2}-\d{2}$/.test(v) && !isNaN(new Date(v).getTime());
    }
    function formatFr(iso) {
        const [y, m, d] = iso.split('-');
        return d + '/' + m + '/' + y;
    }
    function saisonChoisie(form) {
        const select = form.querySelector('.js-saison');
        return select ? select.options[select.selectedIndex] : null;
    }

    /** Valide un champ selon sa règle data-rv. Retourne true si valide. */
    function valider(input) {
        const form = input.form;
        const v = input.value.trim();
        const min = parseFloat(input.dataset.min);
        const max = parseFloat(input.dataset.max);

        switch (input.dataset.rv) {
            case 'texte':
                return feedback(input, v.length >= min && v.length <= max,
                    v.length >= min && v.length <= max ? 'Nom valide.' : `Entre ${min} et ${max} caractères requis.`);

            case 'lettres':
                return feedback(input, REGEX_LETTRES.test(v),
                    REGEX_LETTRES.test(v) ? 'Culture valide.' : 'Lettres uniquement (2 à 60 caractères), sans chiffres.');

            case 'alphanum':
                return feedback(input, REGEX_ALPHANUM.test(v),
                    REGEX_ALPHANUM.test(v) ? 'Valeur valide.' : '2 à 80 caractères : lettres, chiffres, espaces ou tirets.');

            case 'nombre': {
                const n = parseFloat(v.replace(',', '.'));
                const ok = v !== '' && !isNaN(n) && n >= min && n <= max;
                const res = feedback(input, ok, ok ? 'Valeur correcte.' : `Nombre entre ${min} et ${max.toLocaleString('fr-FR')} requis.`);
                if (input.classList.contains('js-quantite') || input.classList.contains('js-superficie')) {
                    return majRendement(form) && res;
                }
                return res;
            }

            case 'choix':
                return feedback(input, v !== '', v !== '' ? 'Sélection valide.' : 'Veuillez faire un choix.');

            case 'saison': {
                const opt = saisonChoisie(form);
                if (v === '' || !opt) { return feedback(input, false, 'Veuillez choisir une saison agricole.'); }
                if (opt.dataset.statut !== 'en_cours') { return feedback(input, false, 'Seules les saisons en cours acceptent des récoltes.'); }
                const dateInput = form.querySelector('[data-rv="date-recolte"]');
                if (dateInput && dateInput.value) { valider(dateInput); }
                return feedback(input, true, `Saison ouverte du ${formatFr(opt.dataset.debut)} au ${formatFr(opt.dataset.fin)}.`);
            }

            case 'optionnel': {
                const ok = v.length <= max;
                return feedback(input, ok, v === '' ? '' : (ok ? `${v.length}/${max} caractères.` : `Maximum ${max} caractères.`));
            }

            case 'date-debut':
            case 'date-fin': {
                const debut = form.querySelector('[data-rv="date-debut"]');
                const fin = form.querySelector('[data-rv="date-fin"]');
                if (!dateValide(v)) { return feedback(input, false, 'Date obligatoire.'); }
                if (dateValide(debut.value) && dateValide(fin.value)) {
                    if (fin.value <= debut.value) {
                        feedback(debut, true, 'Date valide.');
                        return feedback(fin, false, 'La date de fin doit être après la date de début.');
                    }
                    const limite = new Date(debut.value);
                    limite.setMonth(limite.getMonth() + 12);
                    if (new Date(fin.value) > limite) {
                        feedback(debut, true, 'Date valide.');
                        return feedback(fin, false, 'Une saison ne peut pas dépasser 12 mois.');
                    }
                    feedback(debut, true, 'Date valide.');
                    return feedback(fin, true, 'Période valide.');
                }
                return feedback(input, true, 'Date valide.');
            }

            case 'date-recolte': {
                if (!dateValide(v)) { return feedback(input, false, 'Date de récolte obligatoire.'); }
                if (v > AUJOURDHUI) { return feedback(input, false, 'La date de récolte ne peut pas être dans le futur.'); }
                const opt = saisonChoisie(form);
                if (opt && opt.value) {
                    if (v < opt.dataset.debut || v > opt.dataset.fin) {
                        return feedback(input, false, `Hors saison : choisissez une date entre le ${formatFr(opt.dataset.debut)} et le ${formatFr(opt.dataset.fin)}.`);
                    }
                }
                return feedback(input, true, 'Date comprise dans la saison.');
            }
        }
        return true;
    }

    /** Règle métier R3 : calcul et contrôle du rendement (t/ha) en direct. */
    function majRendement(form) {
        const q = form.querySelector('.js-quantite');
        const s = form.querySelector('.js-superficie');
        const out = form.querySelector('.js-rendement');
        const box = form.querySelector('.rendement-preview');
        if (!q || !s || !out) { return true; }
        const quantite = parseFloat(q.value.replace(',', '.'));
        const superficie = parseFloat(s.value.replace(',', '.'));
        if (!(quantite > 0) || !(superficie > 0)) {
            out.textContent = '—';
            box.className = 'rendement-preview alert alert-light border d-flex align-items-center gap-2 small mt-3 mb-0';
            return true;
        }
        const rendement = quantite / 1000 / superficie;
        const ok = rendement <= RENDEMENT_MAX;
        out.textContent = rendement.toLocaleString('fr-FR', { maximumFractionDigits: 2 }) + ' t/ha' + (ok ? '' : ` — irréaliste (max ${RENDEMENT_MAX} t/ha)`);
        box.className = 'rendement-preview alert ' + (ok ? 'alert-success' : 'alert-danger') + ' d-flex align-items-center gap-2 small mt-3 mb-0';
        if (!ok) { feedback(s, false, 'Rendement irréaliste : vérifiez la quantité ou la superficie.'); }
        return ok;
    }

    document.querySelectorAll('form.js-recolte-form').forEach((form) => {
        const champs = form.querySelectorAll('[data-rv]');

        champs.forEach((input) => {
            // Blocage en direct des chiffres dans les champs "lettres"
            if (input.dataset.rv === 'lettres') {
                input.addEventListener('input', () => {
                    if (/\d/.test(input.value)) { input.value = input.value.replace(/\d/g, ''); }
                });
            }
            input.addEventListener(input.tagName === 'SELECT' ? 'change' : 'input', () => valider(input));
            input.addEventListener('blur', () => valider(input));
        });

        form.addEventListener('submit', (event) => {
            let toutValide = true;
            champs.forEach((input) => { if (!valider(input)) { toutValide = false; } });
            if (!majRendement(form)) { toutValide = false; }
            if (!toutValide) {
                event.preventDefault();
                const premier = form.querySelector('.is-invalid');
                if (premier) { premier.focus(); }
            }
        });

        majRendement(form);
    });

    // Réouverture automatique du formulaire après une erreur serveur (pattern PRG)
    window.addEventListener('load', () => {
        const cible = window.AP_OPEN_MODAL || '';
        if (!cible || typeof bootstrap === 'undefined') { return; }
        const modal = document.querySelector(`[data-open-modal="${cible}"]`);
        if (modal) {
            bootstrap.Modal.getOrCreateInstance(modal).show();
            modal.querySelectorAll('[data-rv]').forEach((input) => { if (input.value) { valider(input); } });
        }
    });
})();
