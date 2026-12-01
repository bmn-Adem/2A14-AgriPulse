function afficherErreurs(form, erreurs) {
    var zone = form.parentElement.querySelector('.erreurs-js');
    if (erreurs.length === 0) {
        zone.classList.add('d-none');
        zone.innerHTML = '';
        return true;
    }
    var html = '<ul class="mb-0 ps-3">';
    for (var i = 0; i < erreurs.length; i++) {
        html += '<li>' + erreurs[i] + '</li>';
    }
    zone.innerHTML = html + '</ul>';
    zone.classList.remove('d-none');
    zone.scrollIntoView({ behavior: 'smooth', block: 'center' });
    return false;
}

function marquer(champ, valide) {
    if (!champ) {
        return;
    }
    champ.classList.remove('is-valid', 'is-invalid');
    champ.classList.add(valide ? 'is-valid' : 'is-invalid');
}

function validerMateriel(form) {
    var erreurs = [];
    var nom = form.nom.value.trim();
    var prix = parseFloat(form.prix_jour.value);
    var localisation = form.localisation.value.trim();

    var nomOk = nom.length >= 3 && nom.length <= 100;
    marquer(form.nom, nomOk);
    if (!nomOk) {
        erreurs.push('Le nom du matériel doit contenir entre 3 et 100 caractères.');
    }

    marquer(form.categorie, form.categorie.value !== '');
    if (form.categorie.value === '') {
        erreurs.push('Veuillez choisir une catégorie.');
    }

    var prixOk = !isNaN(prix) && prix > 0 && prix <= 10000;
    marquer(form.prix_jour, prixOk);
    if (!prixOk) {
        erreurs.push('Le prix par jour doit être un nombre entre 1 et 10 000 DT.');
    }

    var localisationOk = /^[a-zA-ZÀ-ÿ\s\-]{2,80}$/.test(localisation);
    marquer(form.localisation, localisationOk);
    if (!localisationOk) {
        erreurs.push('La localisation doit contenir uniquement des lettres (ex : Béja).');
    }

    if (form.description.value.length > 255) {
        erreurs.push('La description ne doit pas dépasser 255 caractères.');
    }

    return afficherErreurs(form, erreurs);
}

function nombreDeJours(debut, fin) {
    var unJour = 24 * 60 * 60 * 1000;
    return Math.round((new Date(fin) - new Date(debut)) / unJour) + 1;
}

function calculerTotal(form) {
    var option = form.materiel_id.options[form.materiel_id.selectedIndex];
    var zone = form.querySelector('.total-valeur');
    var debut = form.date_debut.value;
    var fin = form.date_fin.value;

    if (!option || option.value === '' || debut === '' || fin === '' || fin < debut) {
        zone.textContent = '—';
        return;
    }
    var jours = nombreDeJours(debut, fin);
    var total = jours * parseFloat(option.getAttribute('data-prix'));
    zone.textContent = total.toFixed(2) + ' DT (' + jours + ' jour' + (jours > 1 ? 's' : '') + ')';
}

function validerReservation(form) {
    var erreurs = [];
    var aujourdhui = new Date().toISOString().slice(0, 10);
    var option = form.materiel_id.options[form.materiel_id.selectedIndex];
    var debut = form.date_debut.value;
    var fin = form.date_fin.value;

    if (form.user_id && form.user_id.value === '') {
        marquer(form.user_id, false);
        erreurs.push('Veuillez choisir un agriculteur.');
    }

    if (form.materiel_id.value === '') {
        marquer(form.materiel_id, false);
        erreurs.push('Veuillez choisir un matériel.');
    } else if (option.getAttribute('data-etat') === 'maintenance') {
        marquer(form.materiel_id, false);
        erreurs.push('Ce matériel est en maintenance : il ne peut pas être réservé.');
    } else {
        marquer(form.materiel_id, true);
    }

    if (debut === '' || fin === '') {
        marquer(form.date_debut, debut !== '');
        marquer(form.date_fin, fin !== '');
        erreurs.push('Les dates de début et de fin sont obligatoires.');
    } else {
        var nouvelle = !form.statut;
        if (nouvelle && debut < aujourdhui && form.action.indexOf('&id=') === -1) {
            marquer(form.date_debut, false);
            erreurs.push('La date de début ne peut pas être dans le passé.');
        } else {
            marquer(form.date_debut, true);
        }
        if (fin < debut) {
            marquer(form.date_fin, false);
            erreurs.push('La date de fin doit être après la date de début.');
        } else if (nombreDeJours(debut, fin) > 30) {
            marquer(form.date_fin, false);
            erreurs.push('Une réservation ne peut pas dépasser 30 jours.');
        } else {
            marquer(form.date_fin, true);
        }
    }

    if (form.commentaire.value.length > 255) {
        erreurs.push('Le commentaire ne doit pas dépasser 255 caractères.');
    }

    return afficherErreurs(form, erreurs);
}

document.addEventListener('DOMContentLoaded', function () {
    var formulaires = document.querySelectorAll('form');
    for (var i = 0; i < formulaires.length; i++) {
        if (formulaires[i].materiel_id && formulaires[i].date_debut) {
            calculerTotal(formulaires[i]);
        }
    }
});
