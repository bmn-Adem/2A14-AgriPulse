<?php
$positionPh = max(0, min(100, $d->getPh() / 14 * 100));
$nutriments = [
    'N' => [$d->getAzote(), 20, 60],
    'P' => [$d->getPhosphore(), 15, 50],
    'K' => [$d->getPotassium(), 100, 300],
];
?>
<?php $couleursFertilite = ['Bonne' => 'success', 'Moyenne' => 'warning', 'Faible' => 'danger']; ?>
<div class="d-flex align-items-center justify-content-between mb-2 small">
    <span class="fw-semibold"><i class="bi bi-speedometer2 me-1"></i>Fertilité du sol</span>
    <span class="badge bg-<?= $couleursFertilite[$d->getNiveauFertilite()] ?>"><?= $d->getScoreFertilite() ?>/100 · <?= $d->getNiveauFertilite() ?></span>
</div>
<div class="mesure">
    <div class="d-flex justify-content-between small"><span class="fw-semibold">pH <?= $d->getPh() ?></span><span><?= $d->getEtatPh() ?></span></div>
    <div class="ph-echelle"><span class="ph-curseur" style="left: <?= $positionPh ?>%;"></span></div>
    <div class="d-flex justify-content-between ph-legende"><span>0 acide</span><span>7 neutre</span><span>14 basique</span></div>
</div>
<div class="mesure">
    <div class="d-flex justify-content-between small"><span class="fw-semibold">Humidité <?= $d->getHumidite() ?> %</span><span><?= $d->getEtatHumidite() ?></span></div>
    <div class="progress" style="height: 8px;">
        <div class="progress-bar <?= $d->getEtatHumidite() === 'Correct' ? 'bg-info' : 'bg-warning' ?>" style="width: <?= min(100, $d->getHumidite()) ?>%;"></div>
    </div>
</div>
<div class="mesure mb-0">
    <div class="small fw-semibold mb-1">Nutriments (mg/kg)</div>
    <?php foreach ($nutriments as $lettre => [$valeurNutriment, $seuil, $optimal]): ?>
        <div class="d-flex align-items-center gap-2 small mb-1">
            <span class="npk-lettre"><?= $lettre ?></span>
            <div class="progress flex-grow-1" style="height: 6px;">
                <div class="progress-bar <?= $valeurNutriment < $seuil ? 'bg-danger' : 'bg-success' ?>" style="width: <?= min(100, $valeurNutriment / $optimal * 100) ?>%;"></div>
            </div>
            <span class="text-nowrap" style="width: 48px;"><?= $valeurNutriment ?></span>
        </div>
    <?php endforeach; ?>
</div>