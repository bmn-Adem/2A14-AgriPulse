document.addEventListener('DOMContentLoaded', function () {
    var zone = document.getElementById('calendrier-dispo');
    var formulaire = zone ? zone.closest('form') : null;
    if (!zone || !formulaire) {
        return;
    }
    var periodes = window.AP_PERIODES_RESERVEES || {};
    var champMateriel = formulaire.elements.materiel_id;
    var champDebut = formulaire.elements.date_debut;
    var champFin = formulaire.elements.date_fin;
    var conteneur = zone.querySelector('.calendrier-mois');
    var joursSemaine = ['L', 'M', 'M', 'J', 'V', 'S', 'D'];

    var versIso = function (date) {
        return date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0');
    };
    var aujourdhui = versIso(new Date());

    var estReserve = function (iso) {
        return (periodes[champMateriel.value] || []).some(function (p) { return iso >= p[0] && iso <= p[1]; });
    };

    var periodeLibre = function (debut, fin) {
        return !(periodes[champMateriel.value] || []).some(function (p) { return p[0] <= fin && p[1] >= debut; });
    };

    var actualiserTotal = function () {
        if (typeof calculerTotal === 'function') {
            calculerTotal(formulaire);
        }
    };

    var choisirJour = function (iso) {
        if (!champDebut.value || champFin.value || iso < champDebut.value) {
            champDebut.value = iso;
            champFin.value = '';
        } else if (periodeLibre(champDebut.value, iso)) {
            champFin.value = iso;
        } else {
            champDebut.value = iso;
            champFin.value = '';
        }
        actualiserTotal();
        dessiner();
    };

    var dessinerMois = function (annee, mois) {
        var colonne = document.createElement('div');
        colonne.className = 'col-md-6';
        var titre = document.createElement('div');
        titre.className = 'titre-mois';
        titre.textContent = new Date(annee, mois, 1).toLocaleDateString('fr-FR', { month: 'long', year: 'numeric' });
        var grille = document.createElement('div');
        grille.className = 'grille';
        joursSemaine.forEach(function (j) {
            var cellule = document.createElement('div');
            cellule.className = 'entete';
            cellule.textContent = j;
            grille.appendChild(cellule);
        });
        var decalage = (new Date(annee, mois, 1).getDay() + 6) % 7;
        for (var v = 0; v < decalage; v++) {
            grille.appendChild(document.createElement('div'));
        }
        var nbJours = new Date(annee, mois + 1, 0).getDate();
        for (var j = 1; j <= nbJours; j++) {
            var iso = versIso(new Date(annee, mois, j));
            var cellule = document.createElement('div');
            cellule.className = 'jour';
            cellule.textContent = j;
            if (iso < aujourdhui) {
                cellule.classList.add('passe');
            } else if (estReserve(iso)) {
                cellule.classList.add('reserve');
                cellule.title = 'Déjà réservé';
            } else {
                if (champDebut.value && iso >= champDebut.value && iso <= (champFin.value || champDebut.value)) {
                    cellule.classList.add('choisi');
                }
                cellule.dataset.date = iso;
                cellule.addEventListener('click', function () { choisirJour(this.dataset.date); });
            }
            grille.appendChild(cellule);
        }
        colonne.appendChild(titre);
        colonne.appendChild(grille);
        conteneur.appendChild(colonne);
    };

    var dessiner = function () {
        conteneur.innerHTML = '';
        if (!champMateriel.value) {
            conteneur.innerHTML = '<div class="col-12 small text-muted">Choisissez un matériel pour voir ses disponibilités.</div>';
            return;
        }
        var maintenant = new Date();
        dessinerMois(maintenant.getFullYear(), maintenant.getMonth());
        dessinerMois(maintenant.getFullYear(), maintenant.getMonth() + 1);
    };

    champMateriel.addEventListener('change', dessiner);
    champDebut.addEventListener('change', dessiner);
    champFin.addEventListener('change', dessiner);
    dessiner();
});
