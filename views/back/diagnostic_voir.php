<link rel="stylesheet" href="public/assets/css/diagnostics.css">
<?php
$e = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
$d = $diagnostic;
$r = $recommandationEditee;
$valeur = fn($champ, $defaut) => $e($_POST[$champ] ?? $defaut);
$classe = fn($champ) => isset($erreurs[$champ]) ? ' is-invalid' : '';
$message = fn($champ) => $e($erreurs[$champ] ?? '');
?>
<div class="container-fluid px-4">
    <a href="index.php?action=admin_diagnostics" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Retour à la liste</a>

    <?php if (!empty($_SESSION['flash_success'])): ?>
        <div class="alert alert-success mt-3"><?= $e($_SESSION['flash_success']) ?></div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>
    <?php if (!empty($_SESSION['flash_error'])): ?>
        <div class="alert alert-danger mt-3"><?= $e($_SESSION['flash_error']) ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <div class="row g-4 mt-1">
        <div class="col-lg-4">
            <div class="card card-agri p-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h2 class="h5 fw-bold mb-0"><?= $e($d->getParcelle()) ?></h2>
                        <div class="small text-muted"><?= $e($d->getAgriculteurNom()) ?> · <?= date('d/m/Y', strtotime($d->getDateAnalyse())) ?></div>
                    </div>
                    <span class="badge <?= $d->estValide() ? 'bg-success' : 'bg-warning text-dark' ?>"><?= $e($d->getStatutLibelle()) ?></span>
                </div>
                <?php require __DIR__ . '/../partials/diagnostic_mesures.php'; ?>
                <a href="index.php?action=admin_diagnostic_form&id=<?= $d->getId() ?>" class="btn btn-outline-primary btn-sm w-100 mt-3"><i class="bi bi-pencil me-1"></i>Modifier les mesures / valider</a>
                <a href="index.php?action=diagnostic_rapport&id=<?= $d->getId() ?>" target="_blank" rel="noopener" class="btn btn-outline-success btn-sm w-100 mt-2"><i class="bi bi-file-earmark-pdf me-1"></i>Rapport PDF</a>
            </div>
            <div class="card card-agri p-4 mt-4">
                <h2 class="h6 fw-bold mb-1"><i class="bi bi-bullseye me-2 text-success"></i>Profil du sol</h2>
                <p class="small text-muted mb-2">100 = valeur dans la zone optimale.</p>
                <div style="position: relative; height: 280px;"><canvas class="radar-sol" data-indices="<?= $e(json_encode($d->getIndicesRadar())) ?>"></canvas></div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card card-agri p-4 mb-4">
                <h2 class="h5 fw-bold mb-3">Recommandations (<?= $d->getNbRecommandations() ?>)</h2>
                <?php foreach ($d->getRecommandations() as $reco): ?>
                    <div class="reco-item priorite-<?= $reco->getPriorite() ?>">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <div class="fw-semibold"><?= $e($reco->getTitre()) ?></div>
                                <div class="small text-muted mb-1">
                                    <?= $e($reco->getTypeLibelle()) ?> · Priorité <?= $e($reco->getPrioriteLibelle()) ?> ·
                                    <?= $reco->estAutomatique() ? '<i class="bi bi-magic"></i> Automatique' : '<i class="bi bi-person-badge"></i> Expert' ?>
                                </div>
                                <div class="small"><?= $e($reco->getDescription()) ?></div>
                            </div>
                            <div class="text-nowrap">
                                <a href="index.php?action=admin_diagnostic_voir&id=<?= $d->getId() ?>&reco=<?= $reco->getId() ?>#form-reco" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                <form method="POST" action="index.php?action=admin_recommandation_supprimer" class="d-inline" onsubmit="return confirm('Supprimer cette recommandation ?')">
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= $reco->getId() ?>">
                                    <input type="hidden" name="diagnostic_id" value="<?= $d->getId() ?>">
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if ($d->getNbRecommandations() === 0): ?>
                    <p class="text-muted mb-0">Aucune recommandation pour ce diagnostic.</p>
                <?php endif; ?>
            </div>

            <div class="card card-agri p-4" id="form-reco">
                <h2 class="h5 fw-bold mb-3"><?= $r ? 'Modifier la recommandation' : 'Ajouter une recommandation d\'expert' ?></h2>
                <?php if (!empty($erreurs['_global'])): ?>
                    <div class="alert alert-danger"><?= $message('_global') ?></div>
                <?php endif; ?>
                <form method="POST" action="index.php?action=admin_diagnostic_voir&id=<?= $d->getId() ?><?= $r ? '&reco=' . $r->getId() : '' ?>" class="form-recommandation" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Type</label>
                            <?php $typeChoisi = $_POST['type'] ?? ($r ? $r->getType() : ''); ?>
                            <select name="type" class="form-select<?= $classe('type') ?>">
                                <option value="">-- Choisir --</option>
                                <?php foreach (RecommandationModel::TYPES as $cle => $libelle): ?>
                                    <option value="<?= $cle ?>" <?= $typeChoisi === $cle ? 'selected' : '' ?>><?= $libelle ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback"><?= $message('type') ?></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Priorité</label>
                            <?php $prioriteChoisie = $_POST['priorite'] ?? ($r ? $r->getPriorite() : ''); ?>
                            <select name="priorite" class="form-select<?= $classe('priorite') ?>">
                                <option value="">-- Choisir --</option>
                                <?php foreach (RecommandationModel::PRIORITES as $cle => $libelle): ?>
                                    <option value="<?= $cle ?>" <?= $prioriteChoisie === $cle ? 'selected' : '' ?>><?= $libelle ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback"><?= $message('priorite') ?></div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Titre</label>
                            <input type="text" name="titre" class="form-control<?= $classe('titre') ?>" value="<?= $valeur('titre', $r ? $r->getTitre() : '') ?>">
                            <div class="invalid-feedback"><?= $message('titre') ?></div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Description <span class="text-muted fw-normal small" id="compteur-description"></span></label>
                            <textarea name="description" rows="3" class="form-control<?= $classe('description') ?>"><?= $valeur('description', $r ? $r->getDescription() : '') ?></textarea>
                            <div class="invalid-feedback"><?= $message('description') ?></div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-agri mt-3"><?= $r ? 'Enregistrer' : 'Ajouter la recommandation' ?></button>
                    <?php if ($r): ?>
                        <a href="index.php?action=admin_diagnostic_voir&id=<?= $d->getId() ?>" class="btn btn-light mt-3 ms-2">Annuler</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</div>
<script src="public/assets/js/diagnostics.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="public/assets/js/diagnostic-radar.js"></script>