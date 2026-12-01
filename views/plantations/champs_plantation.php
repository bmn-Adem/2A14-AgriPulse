<?php
$h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$valeur = static function (string $champ, $defaut) use ($saisie): string {
    return htmlspecialchars((string) (array_key_exists($champ, $saisie) ? $saisie[$champ] : $defaut), ENT_QUOTES, 'UTF-8');
};
$classe = static fn(string $champ): string => isset($erreurs[$champ]) ? ' is-invalid' : '';
$message = static fn(string $champ): string => isset($erreurs[$champ])
    ? '<div class="invalid-feedback d-block">' . htmlspecialchars($erreurs[$champ], ENT_QUOTES, 'UTF-8') . '</div>'
    : '<div class="invalid-feedback"></div>';

$varieteSel = (int) $valeur('variete_id', $plantation?->getVarieteId() ?? 0);
$statutActuel = $plantation?->getStatut() ?? '';
$statutSel = $valeur('statut', $plantation?->getStatut() ?? 'semee');
?>
<input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
<?php if (!empty($erreurs['_global'])): ?>
    <div class="alert alert-danger"><i class="bi bi-x-octagon me-1"></i><?= $h($erreurs['_global']) ?></div>
<?php elseif (!empty($erreurs)): ?>
    <div class="alert alert-warning small"><i class="bi bi-exclamation-triangle me-1"></i>Le formulaire contient <?= count($erreurs) ?> erreur(s) : corrigez les champs signalés en rouge.</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label fw-semibold" for="variete_id">Variété cultivée *</label>
        <select class="form-select<?= $classe('variete_id') ?>" id="variete_id" name="variete_id" required>
            <option value="">— Choisir dans le catalogue —</option>
            <?php foreach ($varietes as $v): ?>
                <option value="<?= $v->getId() ?>" data-cycle="<?= $v->getDureeCycleJours() ?>"
                        data-mois-debut="<?= $v->getMoisSemisDebut() ?>" data-mois-fin="<?= $v->getMoisSemisFin() ?>"
                        data-periode="<?= $h(mb_strtolower($v->getPeriodeSemis())) ?>"
                        <?= $varieteSel === $v->getId() ? 'selected' : '' ?>>
                    <?= $h($v->getNom()) ?> — <?= $h($v->getFamilleLibelle()) ?> (<?= $v->getDureeCycleJours() ?> j)
                </option>
            <?php endforeach; ?>
        </select>
        <div class="form-text" id="aide-variete">Le calendrier de semis de la variété s'affichera ici.</div>
        <?= $message('variete_id') ?>
    </div>

    <?php if ($agriculteurs !== null): $agriSel = (int) $valeur('agriculteur_id', $plantation?->getAgriculteurId() ?? 0); ?>
        <div class="col-md-6">
            <label class="form-label fw-semibold" for="agriculteur_id">Agriculteur *</label>
            <select class="form-select<?= $classe('agriculteur_id') ?>" id="agriculteur_id" name="agriculteur_id" required>
                <option value="">— Choisir —</option>
                <?php foreach ($agriculteurs as $a): ?>
                    <option value="<?= (int) $a['id'] ?>" <?= $agriSel === (int) $a['id'] ? 'selected' : '' ?>><?= $h($a['nom']) ?></option>
                <?php endforeach; ?>
            </select>
            <?= $message('agriculteur_id') ?>
        </div>
    <?php endif; ?>

    <div class="col-md-6">
        <label class="form-label fw-semibold" for="parcelle">Parcelle *</label>
        <input type="text" class="form-control<?= $classe('parcelle') ?>" id="parcelle" name="parcelle" required
               minlength="2" maxlength="80" pattern="[A-Za-zÀ-ÿ0-9 '\-]{2,80}" value="<?= $valeur('parcelle', $plantation?->getParcelle() ?? '') ?>"
               placeholder="Ex : Champ Nord" data-msg-pattern="Lettres, chiffres, espaces et tirets uniquement.">
        <?= $message('parcelle') ?>
    </div>
    <div class="col-md-3">
        <label class="form-label fw-semibold" for="superficie_ha">Superficie (ha) *</label>
        <input type="number" class="form-control<?= $classe('superficie_ha') ?>" id="superficie_ha" name="superficie_ha" required
               min="0.01" max="500" step="0.01" value="<?= $valeur('superficie_ha', $plantation?->getSuperficieHa() ?? '') ?>">
        <?= $message('superficie_ha') ?>
    </div>
    <div class="col-md-3">
        <label class="form-label fw-semibold" for="mode_culture">Mode *</label>
        <?php $modeSel = $valeur('mode_culture', $plantation?->getModeCulture() ?? 'bio'); ?>
        <select class="form-select<?= $classe('mode_culture') ?>" id="mode_culture" name="mode_culture" required>
            <?php foreach (PlantationModel::MODES as $k => $lib): ?>
                <option value="<?= $k ?>" <?= $modeSel === $k ? 'selected' : '' ?>><?= $lib ?></option>
            <?php endforeach; ?>
        </select>
        <?= $message('mode_culture') ?>
    </div>

    <div class="col-md-4">
        <label class="form-label fw-semibold" for="date_semis">Date de semis *</label>
        <input type="date" class="form-control<?= $classe('date_semis') ?>" id="date_semis" name="date_semis" required
               max="<?= date('Y-m-d', strtotime('+60 days')) ?>" min="<?= date('Y-m-d', strtotime('-2 years')) ?>"
               value="<?= $valeur('date_semis', $plantation?->getDateSemis() ?? '') ?>">
        <?= $message('date_semis') ?>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Récolte prévue</label>
        <div class="form-control bg-light" id="apercu-recolte">—</div>
        <div class="form-text">Calculée automatiquement (semis + cycle).</div>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold" for="statut">Statut *</label>
        <select class="form-select<?= $classe('statut') ?>" id="statut" name="statut" required data-statut-actuel="<?= $h($statutActuel) ?>">
            <?php foreach (PlantationModel::STATUTS as $k => $lib):
                $possible = $plantation === null ? in_array($k, ['semee', 'en_croissance'], true) : PlantationModel::transitionAutorisee($statutActuel, $k); ?>
                <option value="<?= $k ?>" <?= $statutSel === $k ? 'selected' : '' ?> <?= $possible ? '' : 'disabled' ?>><?= $lib ?></option>
            <?php endforeach; ?>
        </select>
        <div class="form-text">Le statut ne peut qu'avancer dans le cycle de culture.</div>
        <?= $message('statut') ?>
    </div>

    <div class="col-12">
        <label class="form-label fw-semibold" for="notes">Notes</label>
        <textarea class="form-control<?= $classe('notes') ?>" id="notes" name="notes" rows="2" maxlength="255"
                  placeholder="Facultatif : traitement bio, irrigation, observations..."><?= $valeur('notes', $plantation?->getNotes() ?? '') ?></textarea>
        <?= $message('notes') ?>
    </div>
</div>
