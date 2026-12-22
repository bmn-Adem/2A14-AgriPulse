<?php
$e = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
$d = $diagnostic;
$couleursFertilite = ['Bonne' => '#16A34A', 'Moyenne' => '#D97706', 'Faible' => '#DC2626'];
$couleursPriorite = ['haute' => 'danger', 'moyenne' => 'warning', 'basse' => 'secondary'];
$mesures = [
    ['pH', $d->getPh(), '', '6,0 – 7,5', $d->getEtatPh()],
    ['Humidité', $d->getHumidite(), '%', '20 – 80 %', $d->getEtatHumidite()],
    ['Azote (N)', $d->getAzote(), 'mg/kg', '≥ 20', $d->getAzote() < 20 ? 'Carence' : 'Correct'],
    ['Phosphore (P)', $d->getPhosphore(), 'mg/kg', '≥ 15', $d->getPhosphore() < 15 ? 'Carence' : 'Correct'],
    ['Potassium (K)', $d->getPotassium(), 'mg/kg', '≥ 100', $d->getPotassium() < 100 ? 'Carence' : 'Correct'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapport <?= $e($numeroRapport) ?> — AgriPulse</title>
    <link rel="icon" type="image/png" href="public/assets/images/favicon.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { -webkit-print-color-adjust: exact; print-color-adjust: exact; background: #f1f5f0; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #0f172a; }
        .rapport { max-width: 860px; margin: 2rem auto; background: #fff; border-radius: 14px; padding: 2.2rem 2.5rem; box-shadow: 0 12px 40px rgba(20, 83, 45, .1); }
        .rapport-tete { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #14532d; padding-bottom: 1rem; margin-bottom: 1.5rem; }
        .marque { font-weight: 800; font-size: 1.5rem; color: #14532d; }
        .marque span { color: #16A34A; }
        .score { width: 120px; height: 120px; border-radius: 50%; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #fff; }
        .score strong { font-size: 2rem; line-height: 1; }
        h2 { font-size: 1rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: #14532d; margin: 1.6rem 0 .8rem; }
        .reco { border-left: 4px solid #16A34A; padding: .5rem .9rem; margin-bottom: .6rem; background: #f8faf8; page-break-inside: avoid; }
        .reco.haute { border-color: #DC2626; } .reco.moyenne { border-color: #D97706; } .reco.basse { border-color: #64748b; }
        .pied { border-top: 1px solid #e2e8f0; margin-top: 2rem; padding-top: .8rem; font-size: .8rem; color: #64748b; display: flex; justify-content: space-between; }
        @media print {
            @page { size: A4; margin: 14mm; }
            body { background: #fff; }
            .rapport { box-shadow: none; margin: 0; padding: 0; max-width: none; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="text-center mt-4 no-print d-flex justify-content-center gap-2">
        <button type="button" class="btn btn-success" onclick="window.print()"><i class="bi bi-file-earmark-pdf me-1"></i>Télécharger en PDF</button>
        <a href="<?= ($_SESSION['role'] ?? '') === 'admin' ? 'index.php?action=admin_diagnostic_voir&id=' . $d->getId() : 'index.php?action=diagnostics#mes-diagnostics' ?>" class="btn btn-light">Retour</a>
    </div>
    <div class="rapport">
        <div class="rapport-tete">
            <div>
                <div class="marque">Agri<span>Pulse</span></div>
                <div class="h4 fw-bold mt-2 mb-1">Rapport d'analyse de sol</div>
                <div class="text-muted small">N° <?= $e($numeroRapport) ?> · édité le <?= date('d/m/Y') ?></div>
            </div>
            <div class="score" style="background: <?= $couleursFertilite[$d->getNiveauFertilite()] ?>;">
                <strong><?= $d->getScoreFertilite() ?></strong>
                <span class="small">/ 100</span>
                <span class="small fw-semibold"><?= $e($d->getNiveauFertilite()) ?></span>
            </div>
        </div>

        <div class="row g-3 small">
            <div class="col-sm-4"><div class="text-muted">Parcelle</div><div class="fw-semibold"><?= $e($d->getParcelle()) ?></div></div>
            <div class="col-sm-4"><div class="text-muted">Agriculteur</div><div class="fw-semibold"><?= $e($d->getAgriculteurNom()) ?></div></div>
            <div class="col-sm-4"><div class="text-muted">Date d'analyse</div><div class="fw-semibold"><?= date('d/m/Y', strtotime($d->getDateAnalyse())) ?> · <?= $e($d->getStatutLibelle()) ?></div></div>
        </div>

        <div class="row g-4 align-items-center">
            <div class="col-md-7">
                <h2>Mesures</h2>
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Indicateur</th><th class="text-end">Valeur</th><th>Zone optimale</th><th>État</th></tr></thead>
                    <tbody>
                        <?php foreach ($mesures as [$libelle, $valeur, $unite, $optimal, $etat]): ?>
                            <tr>
                                <td><?= $e($libelle) ?></td>
                                <td class="text-end fw-semibold"><?= $e($valeur) ?> <?= $e($unite) ?></td>
                                <td class="text-muted"><?= $e($optimal) ?></td>
                                <td><span class="badge bg-<?= in_array($etat, ['Neutre', 'Correct'], true) ? 'success' : 'danger' ?>"><?= $e($etat) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="col-md-5">
                <h2>Profil du sol</h2>
                <div style="position: relative; height: 260px;"><canvas class="radar-sol" data-animation="non" data-indices="<?= $e(json_encode($d->getIndicesRadar())) ?>"></canvas></div>
            </div>
        </div>

        <h2>Recommandations (<?= $d->getNbRecommandations() ?>)</h2>
        <?php foreach ($d->getRecommandations() as $reco): ?>
            <div class="reco <?= $e($reco->getPriorite()) ?>">
                <div class="d-flex justify-content-between">
                    <strong><?= $e($reco->getTitre()) ?></strong>
                    <span class="badge bg-<?= $couleursPriorite[$reco->getPriorite()] ?? 'secondary' ?>">Priorité <?= $e($reco->getPrioriteLibelle()) ?></span>
                </div>
                <div class="small text-muted mb-1"><?= $e($reco->getTypeLibelle()) ?> · <?= $reco->estAutomatique() ? 'Générée automatiquement' : 'Conseil d\'expert' ?></div>
                <div class="small"><?= $e($reco->getDescription()) ?></div>
            </div>
        <?php endforeach; ?>
        <?php if ($d->getNbRecommandations() === 0): ?>
            <p class="text-muted small">Aucune recommandation pour ce diagnostic.</p>
        <?php endif; ?>

        <div class="pied">
            <span>AgriPulse · Diagnostic des sols</span>
            <span><?= $d->estValide() ? 'Rapport validé par un expert' : 'Rapport provisoire : en attente de validation' ?></span>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script src="public/assets/js/diagnostic-radar.js"></script>
</body>
</html>