<link rel="stylesheet" href="public/assets/css/diagnostics.css">
<?php
$e = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
$d = $diagnostic;
$valeur = fn($champ, $defaut) => $e($_POST[$champ] ?? $defaut);
$classe = fn($champ) => isset($erreurs[$champ]) ? ' is-invalid' : '';
$message = fn($champ) => $e($erreurs[$champ] ?? '');
?>
<div class="container-fluid px-4" style="max-width: 900px;">
    <a href="index.php?action=admin_diagnostics" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Retour à la liste</a>

    <div class="card card-agri p-4 mt-3">
        <?php if (!empty($erreurs['_global'])): ?>
            <div class="alert alert-danger"><?= $message('_global') ?></div>
        <?php endif; ?>

        <form method="POST" action="index.php?action=admin_diagnostic_form<?= $d ? '&id=' . $d->getId() : '' ?>" class="form-diagnostic" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Agriculteur</label>
                    <?php if ($d): ?>
                        <input type="text" class="form-control" value="<?= $e($d->getAgriculteurNom()) ?>" disabled>
                    <?php else: ?>
                        <?php $userChoisi = (int) ($_POST['user_id'] ?? 0); ?>
                        <select name="user_id" class="form-select<?= $classe('user_id') ?>">
                            <option value="">-- Choisir --</option>
                            <?php foreach ($agriculteurs as $agriculteur): ?>
                                <option value="<?= $agriculteur['id'] ?>" <?= $userChoisi === (int) $agriculteur['id'] ? 'selected' : '' ?>><?= $e($agriculteur['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback"><?= $message('user_id') ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Parcelle</label>
                    <input type="text" name="parcelle" class="form-control<?= $classe('parcelle') ?>" value="<?= $valeur('parcelle', $d ? $d->getParcelle() : '') ?>" placeholder="Ex : Champ Nord">
                    <div class="invalid-feedback"><?= $message('parcelle') ?></div>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Date d'analyse</label>
                    <input type="date" name="date_analyse" class="form-control<?= $classe('date_analyse') ?>" max="<?= date('Y-m-d') ?>" value="<?= $valeur('date_analyse', $d ? $d->getDateAnalyse() : '') ?>">
                    <div class="invalid-feedback"><?= $message('date_analyse') ?></div>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">pH du sol <span id="apercu-ph" class="badge ms-1"></span></label>
                    <input type="number" step="0.1" name="ph" class="form-control<?= $classe('ph') ?>" value="<?= $valeur('ph', $d ? $d->getPh() : '') ?>" placeholder="0 à 14">
                    <div class="invalid-feedback"><?= $message('ph') ?></div>
                </div>
                <div class="col-md-4">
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
                <?php if ($d): ?>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Statut</label>
                        <?php $statutChoisi = $_POST['statut'] ?? $d->getStatut(); ?>
                        <select name="statut" class="form-select<?= $classe('statut') ?>">
                            <?php foreach (DiagnosticModel::STATUTS as $cle => $libelle): ?>
                                <option value="<?= $cle ?>" <?= $statutChoisi === $cle ? 'selected' : '' ?>><?= $libelle ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback"><?= $message('statut') ?></div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="alert alert-light border small mt-4 mb-4">
                <i class="bi bi-magic me-1 text-success"></i>
                Les recommandations automatiques sont générées (ou recalculées) à l'enregistrement selon le pH, l'humidité et les valeurs N/P/K.
            </div>

            <button type="submit" class="btn btn-agri"><?= $d ? 'Enregistrer les modifications' : 'Créer le diagnostic' ?></button>
            <a href="index.php?action=admin_diagnostics" class="btn btn-light ms-2">Annuler</a>
        </form>
    </div>
</div>
<script src="public/assets/js/diagnostics.js"></script>