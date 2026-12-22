document.addEventListener('DOMContentLoaded', function () {
    var donnees = window.AP_GRAPHIQUES;
    if (!donnees || typeof Chart === 'undefined') {
        return;
    }
    var vert = '#16A34A';
    var foret = '#064E3B';
    var ocre = '#A16207';
    var nombre = function (v) { return Math.round(parseFloat(v) * 100) / 100; };
    var libellesQualite = { premium: 'Premium', standard: 'Standard', declassee: 'Déclassée' };
    var couleursQualite = { premium: '#EAB308', standard: vert, declassee: '#94A3B8' };

    new Chart(document.getElementById('graphe-saisons'), {
        type: 'bar',
        data: {
            labels: donnees.saisons.map(function (s) { return s.nom; }),
            datasets: [
                { label: 'Production', data: donnees.saisons.map(function (s) { return nombre(s.production); }), backgroundColor: vert, borderRadius: 6 },
                { label: 'Objectif', data: donnees.saisons.map(function (s) { return nombre(s.objectif_tonnes); }), backgroundColor: '#D1D5DB', borderRadius: 6 }
            ]
        },
        options: { maintainAspectRatio: false, responsive: true, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true } } }
    });

    new Chart(document.getElementById('graphe-qualites'), {
        type: 'doughnut',
        data: {
            labels: donnees.qualites.map(function (q) { return libellesQualite[q.qualite] || q.qualite; }),
            datasets: [{ data: donnees.qualites.map(function (q) { return nombre(q.tonnes); }), backgroundColor: donnees.qualites.map(function (q) { return couleursQualite[q.qualite] || ocre; }) }]
        },
        options: { maintainAspectRatio: false, responsive: true, plugins: { legend: { position: 'bottom' } }, cutout: '62%' }
    });

    new Chart(document.getElementById('graphe-mensuel'), {
        type: 'line',
        data: {
            labels: donnees.mensuel.map(function (m) { return new Date(m.mois + '-01').toLocaleDateString('fr-FR', { month: 'short', year: 'numeric' }); }),
            datasets: [{ label: 'Production', data: donnees.mensuel.map(function (m) { return nombre(m.tonnes); }), borderColor: foret, backgroundColor: 'rgba(22, 163, 74, 0.15)', fill: true, tension: 0.35, pointRadius: 4 }]
        },
        options: { maintainAspectRatio: false, responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });

    new Chart(document.getElementById('graphe-produits'), {
        type: 'bar',
        data: {
            labels: donnees.produits.map(function (p) { return p.produit; }),
            datasets: [{ label: 'Rendement', data: donnees.produits.map(function (p) { return nombre(p.rendement); }), backgroundColor: ocre, borderRadius: 6 }]
        },
        options: { maintainAspectRatio: false, indexAxis: 'y', responsive: true, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true } } }
    });
});
