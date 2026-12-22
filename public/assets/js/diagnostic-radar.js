document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') {
        return;
    }
    document.querySelectorAll('canvas.radar-sol').forEach(function (canvas) {
        var indices = JSON.parse(canvas.dataset.indices || '{}');
        var libelles = Object.keys(indices);
        new Chart(canvas, {
            type: 'radar',
            data: {
                labels: libelles,
                datasets: [
                    {
                        label: 'Cette analyse',
                        data: libelles.map(function (cle) { return indices[cle]; }),
                        backgroundColor: 'rgba(22, 163, 74, 0.25)',
                        borderColor: '#16A34A',
                        pointBackgroundColor: '#16A34A',
                        borderWidth: 2
                    },
                    {
                        label: 'Zone optimale',
                        data: libelles.map(function () { return 100; }),
                        backgroundColor: 'rgba(161, 98, 7, 0.05)',
                        borderColor: '#A16207',
                        borderDash: [6, 4],
                        pointRadius: 0,
                        borderWidth: 1.5
                    }
                ]
            },
            options: {
                maintainAspectRatio: false,
                layout: { padding: { left: 12, right: 12 } },
                animation: canvas.dataset.animation === 'non' ? false : undefined,
                scales: { r: { min: 0, max: 100, ticks: { stepSize: 25, display: false }, pointLabels: { font: { size: 12, weight: '600' } } } },
                plugins: { legend: { position: 'bottom' } }
            }
        });
    });
});