<?php
$pageTitle = 'Nouvelle analyse de sol — AgriPulse';
require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/spinner.php';
require __DIR__ . '/../includes/navbar.php';

$e = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
$d = $diagnostic;
$valeur = fn($champ, $defaut) => $e($_POST[$champ] ?? $defaut);
$classe = fn($champ) => isset($erreurs[$champ]) ? ' is-invalid' : '';
$message = fn($champ) => $e($erreurs[$champ] ?? '');
?>
<link rel="stylesheet" href="public/assets/css/diagnostics.css">
<main class="flex-grow-1 py-5">
    <div class="container" style="max-width: 760px;">
        <a href="index.php?action=diagnostics" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Retour à mes diagnostics</a>
        <div class="card card-agri p-4 p-md-5 mt-3">
            <div class="section-kicker mb-1">Pôle 05 · Diagnostic</div>
            <h1 class="h3 fw-bold text-foret mb-4"><?= $d ? 'Modifier mon analyse' : 'Nouvelle analyse de sol' ?></h1>

            <?php if (!empty($erreurs['_global'])): ?>
                <div class="alert alert-danger"><?= $message('_global') ?></div>
            <?php endif; ?>

            <form method="POST" action="index.php?action=diagnostic_form<?= $d ? '&id=' . $d->getId() : '' ?>" class="form-diagnostic" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label fw-semibold">Parcelle</label>
                        <input type="text" name="parcelle" class="form-control<?= $classe('parcelle') ?>" value="<?= $valeur('parcelle', $d ? $d->getParcelle() : '') ?>" placeholder="Ex : Champ Nord">
                        <div class="invalid-feedback"><?= $message('parcelle') ?></div>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label fw-semibold">Date d'analyse</label>
                        <input type="date" name="date_analyse" class="form-control<?= $classe('date_analyse') ?>" max="<?= date('Y-m-d') ?>" value="<?= $valeur('date_analyse', $d ? $d->getDateAnalyse() : '') ?>">
                        <div class="invalid-feedback"><?= $message('date_analyse') ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">pH du sol <span id="apercu-ph" class="badge ms-1"></span></label>
                        <input type="number" step="0.1" name="ph" class="form-control<?= $classe('ph') ?>" value="<?= $valeur('ph', $d ? $d->getPh() : '') ?>" placeholder="0 à 14">
                        <div class="invalid-feedback"><?= $message('ph') ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Humidité (%)</label>
                        <input type="number" step="0.1" name="humidite" class="form-control<?= $classe('humidite') ?>" value="<?= $valeur('humidite', $d ? $d->getHumidite() : '') ?>" placeholder="0 à 100">
                        <div class="invalid-feedback"><?= $message('humidite') ?></div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Azote N (mg/kg)</label>
                        <input type="number" name="azote" class="form-control<?= $classe('azote') ?>" value="<?= $valeur('azote', $d ? $d->getAzote() : '') ?>">
                        <div class="invalid-feedback"><?= $message('azote') ?></div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Phosphore P (mg/kg)</label>
                        <input type="number" name="phosphore" class="form-control<?= $classe('phosphore') ?>" value="<?= $valeur('phosphore', $d ? $d->getPhosphore() : '') ?>">
                        <div class="invalid-feedback"><?= $message('phosphore') ?></div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Potassium K (mg/kg)</label>
                        <input type="number" name="potassium" class="form-control<?= $classe('potassium') ?>" value="<?= $valeur('potassium', $d ? $d->getPotassium() : '') ?>">
                        <div class="invalid-feedback"><?= $message('potassium') ?></div>
                    </div>
                </div>

                <div class="alert alert-light border small mt-4 mb-4">
                    <i class="bi bi-magic me-1 text-success"></i>
                    À l'enregistrement, AgriPulse génère vos recommandations : chaulage si le sol est acide, irrigation s'il est sec, fertilisation en cas de carence N/P/K.
                </div>

                <button type="submit" class="btn btn-eco w-100"><?= $d ? 'Enregistrer et recalculer' : 'Analyser mon sol' ?></button>
            </form>
        </div>
    </div>
</main>
<script src="public/assets/js/diagnostics.js"></script>
<?php
require __DIR__ . '/../includes/footer.php';
require __DIR__ . '/../includes/scripts.php';
?>