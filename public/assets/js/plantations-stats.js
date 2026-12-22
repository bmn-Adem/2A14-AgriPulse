document.addEventListener('DOMContentLoaded', function () {
    var donnees = window.AP_GRAPHIQUES_PLANTATIONS;
    if (!donnees || typeof Chart === 'undefined') {
        return;
    }
    var couleurs = ['#16A34A', '#A16207', '#0EA5E9', '#7C3AED', '#F97316', '#64748B'];
    var arrondi = function (v) { return Math.round(parseFloat(v) * 100) / 100; };

    new Chart(document.getElementById('graphe-familles'), {
        type: 'doughnut',
        data: {
            labels: donnees.familles.map(function (f) { return donnees.libelles[f.famille] || f.famille; }),
            datasets: [{ data: donnees.familles.map(function (f) { return arrondi(f.hectares); }), backgroundColor: couleurs }]
        },
        options: { maintainAspectRatio: false, cutout: '60%', plugins: { legend: { position: 'right' } } }
    });

    var parMois = {};
    donnees.mois.forEach(function (m) { parMois[m.mois] = m; });
    var mois = [];
    var debut = new Date();
    for (var i = 0; i < 6; i++) {
        var d = new Date(debut.getFullYear(), debut.getMonth() + i, 1);
        var cle = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0');
        mois.push({ libelle: d.toLocaleDateString('fr-FR', { month: 'short', year: 'numeric' }), nb: parMois[cle] ? parseInt(parMois[cle].nb, 10) : 0, ha: parMois[cle] ? arrondi(parMois[cle].hectares) : 0 });
    }

    new Chart(document.getElementById('graphe-mois'), {
        type: 'bar',
        data: {
            labels: mois.map(function (m) { return m.libelle; }),
            datasets: [
                { label: 'Surface (ha)', data: mois.map(function (m) { return m.ha; }), type: 'line', borderColor: '#A16207', backgroundColor: '#A16207', tension: 0, yAxisID: 'y1', order: 0 },
                { label: 'Plantations à récolter', data: mois.map(function (m) { return m.nb; }), backgroundColor: '#16A34A', borderRadius: 6, maxBarThickness: 42, yAxisID: 'y', order: 1 }
            ]
        },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 }, title: { display: true, text: 'Plantations' } },
                y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: 'Hectares' } }
            }
        }
    });
});
