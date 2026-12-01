<?php
/**
 * views/recoltes/form_recolte_modal.php — Module 1 (Adem)
 * Formulaire (modale) d'ajout / modification d'une récolte, partagé entre Back-Office et Front-Office.
 * Variables attendues : $f (key, action, titre, recolte), $formRecolteContext ('back' | 'front'),
 *                       $saisons (SaisonAgricoleModel[]), $agriculteurs (back), $csrfToken, $val, $e
 */
$r = $f['recolte'];
$mk = str_replace('-', ':', $f['key']);
$saisonSel = (int) $val($mk, 'saison_id', $r ? $r->getSaisonId() : 0);
$qualiteSel = $val($mk, 'qualite', $r ? $r->getQualite() : 'standard');
?>
<div class="modal fade" id="modal-<?= $f['key'] ?>" tabindex="-1" data-open-modal="<?= $mk ?>">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" action="index.php?action=<?= $f['action'] ?>" class="modal-content js-recolte-form" novalidate>
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-basket me-2 text-success"></i><?= $f['titre'] ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                <?php if ($r): ?><input type="hidden" name="id" value="<?= $r->getId() ?>"><?php endif; ?>
                <div class="row g-3">
                    <div class="<?= $formRecolteContext === 'back' ? 'col-md-6' : 'col-12' ?> form-group">
                        <label class="form-label fw-semibold">Saison agricole <span class="text-danger">*</span></label>
                        <select name="saison_id" class="form-select js-saison" data-rv="saison">
                            <option value="">-- Choisir une saison en cours --</option>
                            <?php foreach ($saisons as $s): if (!$s->estOuverte() && $s->getId() !== $saisonSel) { continue; } ?>
                                <option value="<?= $s->getId() ?>" data-debut="<?= $s->getDateDebut() ?>" data-fin="<?= $s->getDateFin() ?>" data-statut="<?= $s->getStatut() ?>"
                                    <?= $saisonSel === $s->getId() ? 'selected' : '' ?> <?= $s->estOuverte() ? '' : 'disabled' ?>>
                                    <?= $e($s->getNom()) ?> (<?= date('d/m/Y', strtotime($s->getDateDebut())) ?> → <?= date('d/m/Y', strtotime($s->getDateFin())) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if ($formRecolteContext === 'back'): $agriSel = (int) $val($mk, 'agriculteur_id', $r ? $r->getAgriculteurId() : 0); ?>
                        <div class="col-md-6 form-group">
                            <label class="form-label fw-semibold">Agriculteur <span class="text-danger">*</span></label>
                            <select name="agriculteur_id" class="form-select" data-rv="choix">
                                <option value="">-- Choisir un agriculteur vérifié --</option>
                                <?php foreach ($agriculteurs as $a): ?>
                                    <option value="<?= (int) $a['id'] ?>" <?= $agriSel === (int) $a['id'] ? 'selected' : '' ?>><?= $e($a['nom_complet']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="col-md-6 form-group">
                        <label class="form-label fw-semibold">Produit récolté <span class="text-danger">*</span></label>
                        <input type="text" name="produit" class="form-control" data-rv="alphanum" value="<?= $val($mk, 'produit', $r ? $r->getProduit() : '') ?>" placeholder="Ex : Olives Chemlali">
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="form-label fw-semibold">Parcelle <span class="text-danger">*</span></label>
                        <input type="text" name="parcelle" class="form-control" data-rv="alphanum" value="<?= $val($mk, 'parcelle', $r ? $r->getParcelle() : '') ?>" placeholder="Ex : Parcelle Nord">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="form-label fw-semibold">Date de récolte <span class="text-danger">*</span></label>
                        <input type="date" name="date_recolte" class="form-control" data-rv="date-recolte" max="<?= date('Y-m-d') ?>" value="<?= $val($mk, 'date_recolte', $r ? $r->getDateRecolte() : '') ?>">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="form-label fw-semibold">Quantité (kg) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="quantite_kg" class="form-control js-quantite" data-rv="nombre" data-min="0.01" data-max="1000000" value="<?= $val($mk, 'quantite_kg', $r ? $r->getQuantiteKg() : '') ?>">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="form-label fw-semibold">Superficie (ha) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="superficie_ha" class="form-control js-superficie" data-rv="nombre" data-min="0.01" data-max="1000" value="<?= $val($mk, 'superficie_ha', $r ? $r->getSuperficieHa() : '') ?>">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="form-label fw-semibold">Qualité <span class="text-danger">*</span></label>
                        <select name="qualite" class="form-select" data-rv="choix">
                            <?php foreach (RecolteModel::QUALITES as $k => $lib): ?>
                                <option value="<?= $k ?>" <?= $qualiteSel === $k ? 'selected' : '' ?>><?= $lib ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-8 form-group">
                        <label class="form-label fw-semibold">Observations</label>
                        <input type="text" name="observations" class="form-control" data-rv="optionnel" data-max="255" value="<?= $val($mk, 'observations', $r ? $r->getObservations() : '') ?>" placeholder="Facultatif">
                    </div>
                </div>
                <div class="rendement-preview alert alert-success d-flex align-items-center gap-2 small mt-3 mb-0">
                    <i class="bi bi-graph-up-arrow fs-5"></i>
                    <span>Rendement calculé automatiquement : <strong class="js-rendement">—</strong></span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                <button class="btn btn-agri"><i class="bi bi-check2 me-1"></i>Enregistrer</button>
            </div>
        </form>
    </div>
</div>
