function dateDuJour(decalageJours) {
    var date = new Date();
    date.setDate(date.getDate() + decalageJours);
    return date.toISOString().slice(0, 10);
}

function verifierNombre(valeur, min, max, message) {
    if (valeur.trim() === '' || isNaN(valeur) || Number(valeur) < min || Number(valeur) > max) {
        return message;
    }
    return '';
}

var reglesDiagnostic = {
    user_id: function (valeur) {
        return valeur === '' ? 'Veuillez choisir un agriculteur.' : '';
    },
    parcelle: function (valeur) {
        return /^[A-Za-zÀ-ÿ0-9\s\-']{2,60}$/.test(valeur.trim()) ? '' : 'Nom de parcelle invalide (2 à 60 lettres ou chiffres).';
    },
    date_analyse: function (valeur) {
        if (valeur === '') {
            return "La date d'analyse est obligatoire.";
        }
        if (valeur > dateDuJour(0)) {
            return "La date d'analyse ne peut pas être dans le futur.";
        }
        if (valeur < dateDuJour(-365)) {
            return "L'analyse date de plus d'un an : elle n'est plus fiable.";
        }
        return '';
    },
    ph: function (valeur) {
        return verifierNombre(valeur, 0, 14, 'Le pH doit être compris entre 0 et 14.');
    },
    humidite: function (valeur) {
        return verifierNombre(valeur, 0, 100, "L'humidité doit être comprise entre 0 et 100 %.");
    },
    azote: function (valeur) {
        return verifierNombre(valeur, 0, 1000, "L'azote (N) doit être compris entre 0 et 1000 mg/kg.");
    },
    phosphore: function (valeur) {
        return verifierNombre(valeur, 0, 1000, 'Le phosphore (P) doit être compris entre 0 et 1000 mg/kg.');
    },
    potassium: function (valeur) {
        return verifierNombre(valeur, 0, 1000, 'Le potassium (K) doit être compris entre 0 et 1000 mg/kg.');
    }
};

var reglesRecommandation = {
    type: function (valeur) {
        return valeur === '' ? 'Veuillez choisir un type.' : '';
    },
    priorite: function (valeur) {
        return valeur === '' ? 'Veuillez choisir une priorité.' : '';
    },
    titre: function (valeur) {
        var longueur = valeur.trim().length;
        return longueur < 3 || longueur > 120 ? 'Le titre doit contenir entre 3 et 120 caractères.' : '';
    },
    description: function (valeur) {
        var longueur = valeur.trim().length;
        return longueur < 10 || longueur > 500 ? 'La description doit contenir entre 10 et 500 caractères.' : '';
    }
};

function verifierChamp(champ, regle) {
    var message = regle(champ.value);
    var zone = champ.parentElement.querySelector('.invalid-feedback');
    champ.classList.toggle('is-invalid', message !== '');
    champ.classList.toggle('is-valid', message === '');
    if (zone) {
        zone.textContent = message;
    }
    return message === '';
}

function activerValidation(form, regles) {
    Object.keys(regles).forEach(function (nom) {
        var champ = form.elements[nom];
        if (!champ) {
            return;
        }
        champ.addEventListener('input', function () {
            verifierChamp(champ, regles[nom]);
        });
        champ.addEventListener('change', function () {
            verifierChamp(champ, regles[nom]);
        });
    });

    form.addEventListener('submit', function (evenement) {
        var formulaireValide = true;
        Object.keys(regles).forEach(function (nom) {
            var champ = form.elements[nom];
            if (champ && !verifierChamp(champ, regles[nom])) {
                formulaireValide = false;
            }
        });
        if (!formulaireValide) {
            evenement.preventDefault();
            form.querySelector('.is-invalid').focus();
        }
    });
}

function afficherApercuPh(champ) {
    var badge = document.getElementById('apercu-ph');
    var ph = parseFloat(champ.value);
    if (!badge) {
        return;
    }
    if (isNaN(ph) || ph < 0 || ph > 14) {
        badge.textContent = '';
        badge.className = 'badge ms-1';
    } else if (ph < 6.5) {
        badge.textContent = 'Acide';
        badge.className = 'badge ms-1 bg-danger';
    } else if (ph > 7.5) {
        badge.textContent = 'Basique';
        badge.className = 'badge ms-1 bg-primary';
    } else {
        badge.textContent = 'Neutre';
        badge.className = 'badge ms-1 bg-success';
    }
}

function afficherCompteur(champ) {
    var compteur = document.getElementById('compteur-description');
    if (compteur) {
        compteur.textContent = '(' + champ.value.trim().length + ' / 500)';
    }
}

document.addEventListener('DOMContentLoaded', function () {
    var formDiagnostic = document.querySelector('.form-diagnostic');
    if (formDiagnostic) {
        activerValidation(formDiagnostic, reglesDiagnostic);
        formDiagnostic.elements.ph.addEventListener('input', function () {
            afficherApercuPh(this);
        });
        afficherApercuPh(formDiagnostic.elements.ph);
    }

    var formRecommandation = document.querySelector('.form-recommandation');
    if (formRecommandation) {
        activerValidation(formRecommandation, reglesRecommandation);
        formRecommandation.elements.description.addEventListener('input', function () {
            afficherCompteur(this);
        });
        afficherCompteur(formRecommandation.elements.description);
    }
});