<?php
$h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$valeur = static fn(string $champ, $defaut): string => $h(array_key_exists($champ, $saisie) ? $saisie[$champ] : $defaut);
$classe = static fn(string $champ): string => isset($erreurs[$champ]) ? ' is-invalid' : '';
$message = static fn(string $champ): string => isset($erreurs[$champ]) ? '<div class="invalid-feedback d-block">' . $h($erreurs[$champ]) . '</div>' : '<div class="invalid-feedback"></div>';
$familleSel = $valeur('famille', $variete?->getFamille() ?? '');
$eauSel = $valeur('besoin_eau', $variete?->getBesoinEau() ?? 'moyen');
$debutSel = (int) $valeur('mois_semis_debut', $variete?->getMoisSemisDebut() ?? 0);
$finSel = (int) $valeur('mois_semis_fin', $variete?->getMoisSemisFin() ?? 0);
?>
<div class="container-fluid px-4">
    <a href="index.php?action=admin_varietes" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Retour au catalogue</a>
    <div class="card card-agri p-4 mt-3" style="max-width: 860px;">
        <h2 class="h5 fw-bold mb-1"><?= $variete === null ? 'Ajouter une variété au catalogue' : $h($variete->getNom()) ?></h2>
        <p class="text-muted small mb-4">La fenêtre de semis définit les mois pendant lesquels cette variété peut être plantée.</p>
        <?php if (!empty($erreurs['_global'])): ?><div class="alert alert-danger"><?= $h($erreurs['_global']) ?></div><?php endif; ?>
        <?php if ($variete !== null && $variete->getNbPlantations() > 0): ?>
            <div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i>Variété utilisée par <?= $variete->getNbPlantations() ?> plantation(s) : si vous changez la durée du cycle, leurs dates de récolte prévues seront recalculées.</div>
        <?php endif; ?>

        <form method="POST" action="index.php?action=admin_variete_form<?= $variete ? '&id=' . $variete->getId() : '' ?>" class="js-form-plantation" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
            <div class="row g-3">
                <div class="col-md-7">
                    <label class="form-label fw-semibold" for="nom">Nom de la variété *</label>
                    <input type="text" class="form-control<?= $classe('nom') ?>" id="nom" name="nom" required minlength="2" maxlength="80"
                           pattern="[A-Za-zÀ-ÿ0-9 '\-]{2,80}" data-msg-pattern="Lettres, chiffres, espaces, apostrophes et tirets uniquement."
                           value="<?= $valeur('nom', $variete?->getNom() ?? '') ?>" placeholder="Ex : Blé dur Karim">
                    <?= $message('nom') ?>
                </div>
                <div class="col-md-5">
                    <label class="form-label fw-semibold" for="famille">Famille *</label>
                    <select class="form-select<?= $classe('famille') ?>" id="famille" name="famille" required>
                        <option value="">— Choisir —</option>
                        <?php foreach (VarieteCultureModel::FAMILLES as $k => $lib): ?><option value="<?= $k ?>" <?= $familleSel === $k ? 'selected' : '' ?>><?= $lib ?></option><?php endforeach; ?>
                    </select>
                    <?= $message('famille') ?>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold" for="duree_cycle_jours">Durée du cycle (jours) *</label>
                    <input type="number" class="form-control<?= $classe('duree_cycle_jours') ?>" id="duree_cycle_jours" name="duree_cycle_jours" required min="20" max="400" step="1"
                           value="<?= $valeur('duree_cycle_jours', $variete?->getDureeCycleJours() ?? '') ?>">
                    <?= $message('duree_cycle_jours') ?>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold" for="mois_semis_debut">Semis : de *</label>
                    <select class="form-select<?= $classe('mois_semis_debut') ?>" id="mois_semis_debut" name="mois_semis_debut" required>
                        <option value="">—</option>
                        <?php foreach (VarieteCultureModel::MOIS as $n => $lib): ?><option value="<?= $n ?>" <?= $debutSel === $n ? 'selected' : '' ?>><?= $lib ?></option><?php endforeach; ?>
                    </select>
                    <?= $message('mois_semis_debut') ?>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold" for="mois_semis_fin">à *</label>
                    <select class="form-select<?= $classe('mois_semis_fin') ?>" id="mois_semis_fin" name="mois_semis_fin" required>
                        <option value="">—</option>
                        <?php foreach (VarieteCultureModel::MOIS as $n => $lib): ?><option value="<?= $n ?>" <?= $finSel === $n ? 'selected' : '' ?>><?= $lib ?></option><?php endforeach; ?>
                    </select>
                    <?= $message('mois_semis_fin') ?>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold d-block">Besoin en eau *</label>
                    <?php foreach (VarieteCultureModel::BESOINS_EAU as $k => $lib): ?>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input<?= $classe('besoin_eau') ?>" type="radio" name="besoin_eau" id="eau_<?= $k ?>" value="<?= $k ?>" required <?= $eauSel === $k ? 'checked' : '' ?>>
                            <label class="form-check-label" for="eau_<?= $k ?>"><?= $lib ?></label>
                        </div>
                    <?php endforeach; ?>
                    <?= $message('besoin_eau') ?>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold" for="description">Description</label>
                    <textarea class="form-control<?= $classe('description') ?>" id="description" name="description" rows="2" maxlength="255"><?= $valeur('description', $variete?->getDescription() ?? '') ?></textarea>
                    <?= $message('description') ?>
                </div>
            </div>
            <div class="calendrier-apercu mt-3" id="calendrier-apercu" aria-hidden="true"></div>
            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-agri"><i class="bi bi-save me-1"></i>Enregistrer</button>
                <a href="index.php?action=admin_varietes" class="btn btn-light">Annuler</a>
            </div>
        </form>
    </div>
</div>
<link rel="stylesheet" href="public/assets/css/plantations.css">
<script src="public/assets/js/plantations.js"></script>
