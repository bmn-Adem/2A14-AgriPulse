const AUJOURDHUI = new Date();

function dateDecalee(jours, mois) {
    const date = new Date(AUJOURDHUI);
    date.setDate(date.getDate() + jours);
    date.setMonth(date.getMonth() + mois);
    return date.toISOString().slice(0, 10);
}

function ajouterHeures(heure, duree) {
    const [h, m] = heure.split(':').map(Number);
    const total = h + duree;
    return String(total).padStart(2, '0') + ':' + String(m).padStart(2, '0');
}

function signaler(champ, message) {
    const ancien = champ.parentElement.querySelector('.erreur-champ');
    if (ancien) {
        ancien.remove();
    }
    champ.classList.toggle('is-invalid', message !== '');
    if (message !== '') {
        champ.insertAdjacentHTML('afterend', '<div class="erreur-champ"><i class="bi bi-exclamation-circle me-1"></i>' + message + '</div>');
    }
    return message === '';
}

const controles = {
    atelier: {
        titre: (v) => v.trim().length >= 5 && v.trim().length <= 100 ? '' : 'Le titre doit contenir entre 5 et 100 caractères.',
        theme: (v) => v !== '' ? '' : 'Veuillez choisir un thème.',
        niveau: (v) => v !== '' ? '' : 'Veuillez choisir un niveau.',
        duree_heures: (v) => /^\d+$/.test(v) && v >= 1 && v <= 8 ? '' : 'Durée entière entre 1 et 8 heures.',
        capacite_max: (v) => /^\d+$/.test(v) && v >= 5 && v <= 50 ? '' : 'Capacité entre 5 et 50 participants.',
        description: (v) => v.trim().length >= 20 && v.trim().length <= 500 ? '' : 'La description doit contenir entre 20 et 500 caractères.'
    },
    session: {
        atelier_id: (v, form) => {
            if (v === '') {
                return 'Veuillez choisir un atelier.';
            }
            return optionAtelier(form).dataset.actif === '1' ? '' : 'Cet atelier est désactivé.';
        },
        animateur_id: (v) => v !== '' ? '' : 'Veuillez choisir un animateur.',
        date_session: (v, form) => {
            if (v === '') {
                return 'La date est obligatoire.';
            }
            const dateInitiale = form.dataset.dateInitiale || '';
            if (v === dateInitiale) {
                return '';
            }
            if (v < dateDecalee(3, 0)) {
                return 'Au moins 3 jours à l\'avance.';
            }
            return v > dateDecalee(0, 6) ? 'Pas plus de 6 mois à l\'avance.' : '';
        },
        heure_debut: (v, form) => {
            if (v === '') {
                return 'L\'heure de début est obligatoire.';
            }
            const option = optionAtelier(form);
            const fin = option && option.value !== '' ? ajouterHeures(v, Number(option.dataset.duree)) : v;
            return v >= '08:00' && fin <= '20:00' ? '' : 'La session doit se dérouler entre 08:00 et 20:00.';
        },
        lieu: (v) => /^[A-Za-zÀ-ÿ0-9\s,'\-]{3,80}$/.test(v.trim()) ? '' : 'Lieu : 3 à 80 caractères (lettres, chiffres, virgules).',
        places: (v, form) => {
            const option = optionAtelier(form);
            const maximum = option && option.value !== '' ? Number(option.dataset.capacite) : 50;
            return /^\d+$/.test(v) && v >= 5 && v <= maximum ? '' : 'Entre 5 et ' + maximum + ' places.';
        }
    }
};

function optionAtelier(form) {
    const liste = form.elements.atelier_id;
    return liste.options[liste.selectedIndex];
}

function mettreAJourApercu(form) {
    const zoneFin = form.querySelector('#heure-fin');
    const zonePlaces = form.querySelector('#places-max');
    const option = optionAtelier(form);
    const debut = form.elements.heure_debut.value;
    if (!option || option.value === '') {
        zoneFin.textContent = '—';
        zonePlaces.textContent = '';
        return;
    }
    zonePlaces.textContent = '(max ' + option.dataset.capacite + ')';
    zoneFin.textContent = debut !== '' ? ajouterHeures(debut, Number(option.dataset.duree)) + ' (' + option.dataset.duree + ' h)' : '—';
}

function brancherFormulaire(form) {
    const regles = controles[form.dataset.validation];

    form.addEventListener('submit', (evenement) => {
        let valide = true;
        Object.keys(regles).forEach((nom) => {
            const champ = form.elements[nom];
            if (champ && !signaler(champ, regles[nom](champ.value, form))) {
                valide = false;
            }
        });
        if (!valide) {
            evenement.preventDefault();
        }
    });

    Object.keys(regles).forEach((nom) => {
        const champ = form.elements[nom];
        if (champ) {
            champ.addEventListener('blur', () => signaler(champ, regles[nom](champ.value, form)));
        }
    });

    if (form.dataset.validation === 'session') {
        ['atelier_id', 'heure_debut'].forEach((nom) => form.elements[nom].addEventListener('change', () => mettreAJourApercu(form)));
        mettreAJourApercu(form);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-validation]').forEach(brancherFormulaire);

    document.querySelectorAll('.offcanvas[data-ouvrir="1"]').forEach((panneau) => {
        bootstrap.Offcanvas.getOrCreateInstance(panneau).show();
    });
});
