<?php
/**
 * views/back/recoltes.php — Module 1 (Adem) — Back-Office
 * Variables : $onglet, $saisons (SaisonAgricoleModel[]), $recoltes (RecolteModel[]),
 *             $agriculteurs, $statsRecoltes, $filtreSaison, $filtreQualite, $recherche, $csrfToken
 */
$flashErrors = $_SESSION['flash_errors'] ?? [];
$oldInput = $_SESSION['old_input'] ?? [];
$openModal = $_SESSION['open_modal'] ?? '';
unset($_SESSION['flash_errors'], $_SESSION['old_input'], $_SESSION['open_modal']);

$e = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
/** Valeur à afficher dans un champ : saisie précédente si ce formulaire est rouvert après erreur. */
$val = static function (string $modalKey, string $champ, $defaut) use ($openModal, $oldInput): string {
    $v = ($openModal === $modalKey && array_key_exists($champ, $oldInput)) ? $oldInput[$champ] : $defaut;
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
};
$badgeStatut = ['planifiee' => 'bg-secondary', 'en_cours' => 'bg-success', 'cloturee' => 'bg-dark'];
$badgeQualite = ['premium' => 'bg-warning text-dark', 'standard' => 'bg-success', 'declassee' => 'bg-secondary'];
?>
<div class="container-fluid px-4">

    <?php if (!empty($_SESSION['flash_success'])): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="bi bi-check-circle-fill me-2"></i><?= $e($_SESSION['flash_success']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>
    <?php if (!empty($flashErrors)): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm">
            <strong><i class="bi bi-exclamation-octagon-fill me-1"></i>Opération refusée :</strong>
            <ul class="mb-0 ps-3 small mt-1">
                <?php foreach ($flashErrors as $err): ?><li><?= $e($err) ?></li><?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- KPIs -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3"><div class="card card-agri p-3 border-start border-4 border-success">
            <div class="text-muted small fw-semibold">Récoltes enregistrées</div>
            <div class="fs-3 fw-bold"><?= $statsRecoltes['nb_recoltes'] ?></div>
        </div></div>
        <div class="col-6 col-xl-3"><div class="card card-agri p-3 border-start border-4 border-primary">
            <div class="text-muted small fw-semibold">Production totale</div>
            <div class="fs-3 fw-bold text-primary"><?= number_format($statsRecoltes['total_tonnes'], 1, ',', ' ') ?> t</div>
        </div></div>
        <div class="col-6 col-xl-3"><div class="card card-agri p-3 border-start border-4 border-warning">
            <div class="text-muted small fw-semibold">Rendement moyen</div>
            <div class="fs-3 fw-bold text-warning"><?= number_format($statsRecoltes['rendement_moyen'], 2, ',', ' ') ?> t/ha</div>
        </div></div>
        <div class="col-6 col-xl-3"><div class="card card-agri p-3 border-start border-4 border-info">
            <div class="text-muted small fw-semibold">Saisons en cours</div>
            <div class="fs-3 fw-bold text-info"><?= $statsRecoltes['saisons_en_cours'] ?></div>
        </div></div>
    </div>

    <!-- Onglets -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <ul class="nav nav-pills">
            <li class="nav-item"><a class="nav-link <?= $onglet === 'recoltes' ? 'active' : '' ?>" href="index.php?action=admin_recoltes"><i class="bi bi-basket me-1"></i>Récoltes</a></li>
            <li class="nav-item"><a class="nav-link <?= $onglet === 'saisons' ? 'active' : '' ?>" href="index.php?action=admin_recoltes&onglet=saisons"><i class="bi bi-calendar-range me-1"></i>Saisons agricoles</a></li>
            <li class="nav-item"><a class="nav-link <?= $onglet === 'stats' ? 'active' : '' ?>" href="index.php?action=admin_recoltes&onglet=stats"><i class="bi bi-bar-chart-line me-1"></i>Statistiques</a></li>
        </ul>
        <?php if ($onglet === 'recoltes'): ?>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-success" href="index.php?<?= $e(http_build_query(['action' => 'admin_recoltes_export', 'saison' => $filtreSaison, 'qualite' => $filtreQualite, 'search' => $recherche])) ?>"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Exporter (Excel)</a>
                <button class="btn btn-agri" data-bs-toggle="modal" data-bs-target="#modal-admin_recolte_create-0"><i class="bi bi-plus-lg me-1"></i>Nouvelle récolte</button>
            </div>
        <?php elseif ($onglet === 'saisons'): ?>
            <button class="btn btn-agri" data-bs-toggle="modal" data-bs-target="#modal-admin_saison_create-0"><i class="bi bi-plus-lg me-1"></i>Nouvelle saison</button>
        <?php endif; ?>
    </div>

<?php if ($onglet === 'recoltes'): ?>
    <!-- ===================== ONGLET RÉCOLTES ===================== -->
    <form method="GET" action="index.php" class="card card-agri p-3 mb-3">
        <input type="hidden" name="action" value="admin_recoltes">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Recherche</label>
                <input type="text" name="search" class="form-control" value="<?= $e($recherche) ?>" placeholder="Produit, parcelle, agriculteur...">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Saison</label>
                <select name="saison" class="form-select">
                    <option value="0">Toutes les saisons</option>
                    <?php foreach ($saisons as $s): ?>
                        <option value="<?= $s->getId() ?>" <?= $filtreSaison === $s->getId() ? 'selected' : '' ?>><?= $e($s->getNom()) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Qualité</label>
                <select name="qualite" class="form-select">
                    <option value="">Toutes</option>
                    <?php foreach (RecolteModel::QUALITES as $k => $lib): ?>
                        <option value="<?= $k ?>" <?= $filtreQualite === $k ? 'selected' : '' ?>><?= $lib ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-agri flex-grow-1"><i class="bi bi-funnel"></i> Filtrer</button>
                <a href="index.php?action=admin_recoltes" class="btn btn-outline-secondary" title="Réinitialiser"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </div>
    </form>

    <div class="card card-agri overflow-hidden mb-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Produit / Parcelle</th><th>Saison</th><th>Agriculteur</th><th>Date</th><th class="text-end">Quantité</th><th class="text-end">Rendement</th><th>Qualité</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                <?php if (empty($recoltes)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Aucune récolte ne correspond aux filtres.</td></tr>
                <?php endif; ?>
                <?php foreach ($recoltes as $r): ?>
                    <tr>
                        <td><div class="fw-semibold"><?= $e($r->getProduit()) ?></div><div class="small text-muted"><?= $e($r->getParcelle()) ?> · <?= number_format($r->getSuperficieHa(), 2, ',', ' ') ?> ha</div></td>
                        <td><div class="small"><?= $e($r->getSaisonNom()) ?></div><span class="badge <?= $badgeStatut[$r->getSaisonStatut()] ?? 'bg-secondary' ?>"><?= $e(SaisonAgricoleModel::STATUTS[$r->getSaisonStatut()] ?? '') ?></span></td>
                        <td class="small"><?= $e($r->getAgriculteurNom()) ?></td>
                        <td class="small"><?= date('d/m/Y', strtotime($r->getDateRecolte())) ?></td>
                        <td class="text-end fw-semibold"><?= number_format($r->getQuantiteKg(), 0, ',', ' ') ?> kg</td>
                        <td class="text-end"><?= number_format($r->getRendement(), 2, ',', ' ') ?> t/ha</td>
                        <td><span class="badge <?= $badgeQualite[$r->getQualite()] ?>"><?= $e($r->getQualiteLibelle()) ?></span></td>
                        <td class="text-end text-nowrap">
                            <?php if ($r->estModifiable()): ?>
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modal-admin_recolte_update-<?= $r->getId() ?>" title="Modifier"><i class="bi bi-pencil"></i></button>
                                <form method="POST" action="index.php?action=admin_recolte_delete" class="d-inline" onsubmit="return confirm('Supprimer définitivement cette récolte ?');">
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= $r->getId() ?>">
                                    <button class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></button>
                                </form>
                            <?php else: ?>
                                <span class="badge bg-light text-muted border" title="Saison non en cours : récolte archivée"><i class="bi bi-lock-fill me-1"></i>Archivée</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($onglet === 'saisons'): ?>
    <!-- ===================== ONGLET SAISONS ===================== -->
    <div class="row g-3 mb-4">
        <?php if (empty($saisons)): ?>
            <div class="col-12"><div class="card card-agri p-4 text-center text-muted">Aucune saison agricole. Créez la première saison.</div></div>
        <?php endif; ?>
        <?php foreach ($saisons as $s): $taux = $s->getTauxRealisation(); ?>
            <div class="col-md-6 col-xl-4">
                <div class="card card-agri p-3 h-100">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <div class="fw-bold"><?= $e($s->getNom()) ?></div>
                            <div class="small text-muted"><i class="bi bi-flower2 me-1"></i><?= $e($s->getCulture()) ?></div>
                        </div>
                        <span class="badge <?= $badgeStatut[$s->getStatut()] ?>"><?= $e($s->getStatutLibelle()) ?></span>
                    </div>
                    <?php if ($s->estObjectifAtteint()): ?>
                        <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle mb-2"><i class="bi bi-trophy-fill me-1"></i>Objectif atteint</span>
                    <?php endif; ?>
                    <?php $jours = $s->getJoursRestants(); if ($jours !== null): ?>
                        <div class="small fw-semibold <?= $jours <= 15 ? 'text-danger' : 'text-success' ?> mb-2"><i class="bi bi-hourglass-split me-1"></i><?= $jours === 0 ? 'Dernier jour de la saison' : 'Encore ' . $jours . ' jour(s) pour récolter' ?></div>
                    <?php endif; ?>
                    <div class="small mb-2"><i class="bi bi-calendar3 me-1"></i><?= date('d/m/Y', strtotime($s->getDateDebut())) ?> → <?= date('d/m/Y', strtotime($s->getDateFin())) ?></div>
                    <div class="d-flex justify-content-between small mb-1">
                        <span><?= number_format($s->getTotalTonnes(), 1, ',', ' ') ?> t / <?= number_format($s->getObjectifTonnes(), 0, ',', ' ') ?> t</span>
                        <span class="fw-semibold"><?= $taux ?> %</span>
                    </div>
                    <div class="progress mb-2" style="height: 8px;">
                        <div class="progress-bar <?= $taux >= 100 ? 'bg-success' : 'bg-warning' ?>" style="width: <?= min(100, $taux) ?>%"></div>
                    </div>
                    <div class="small text-muted mb-3"><?= $s->getNbRecoltes() ?> récolte(s)<?= $s->getDescription() ? ' · ' . $e($s->getDescription()) : '' ?></div>
                    <div class="mt-auto d-flex gap-2">
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modal-admin_saison_update-<?= $s->getId() ?>"><i class="bi bi-pencil me-1"></i>Modifier</button>
                        <a class="btn btn-sm btn-outline-secondary" href="index.php?action=admin_recoltes&saison=<?= $s->getId() ?>"><i class="bi bi-list-ul me-1"></i>Récoltes</a>
                        <form method="POST" action="index.php?action=admin_saison_delete" class="ms-auto" onsubmit="return confirm('Supprimer cette saison ?');">
                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= $s->getId() ?>">
                            <button class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="row g-3">
        <div class="col-xl-7">
            <div class="card card-agri p-3 h-100">
                <h2 class="h6 fw-bold mb-3"><i class="bi bi-bullseye me-2 text-success"></i>Production réelle et objectif par saison (t)</h2>
                <div style="position: relative; height: 300px;"><canvas id="graphe-saisons"></canvas></div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card card-agri p-3 h-100">
                <h2 class="h6 fw-bold mb-3"><i class="bi bi-award me-2 text-warning"></i>Répartition par qualité (t)</h2>
                <div style="position: relative; height: 300px;"><canvas id="graphe-qualites"></canvas></div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card card-agri p-3 h-100">
                <h2 class="h6 fw-bold mb-3"><i class="bi bi-graph-up-arrow me-2 text-primary"></i>Production des 12 derniers mois (t)</h2>
                <div style="position: relative; height: 300px;"><canvas id="graphe-mensuel"></canvas></div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card card-agri p-3 h-100">
                <h2 class="h6 fw-bold mb-3"><i class="bi bi-trophy me-2 text-success"></i>Rendement moyen par produit (t/ha)</h2>
                <div style="position: relative; height: 300px;"><canvas id="graphe-produits"></canvas></div>
            </div>
        </div>
    </div>
    <script>window.AP_GRAPHIQUES = <?= json_encode($graphiques, JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script src="public/assets/js/recoltes-stats.js"></script>
<?php endif; ?>
</div>

<?php
/* ===================== MODALES SAISONS ===================== */
$formsSaison = [['key' => 'admin_saison_create-0', 'action' => 'admin_saison_create', 'titre' => 'Nouvelle saison agricole', 'saison' => null]];
foreach ($saisons as $s) {
    $formsSaison[] = ['key' => 'admin_saison_update-' . $s->getId(), 'action' => 'admin_saison_update', 'titre' => 'Modifier la saison', 'saison' => $s];
}
foreach ($formsSaison as $f):
    $s = $f['saison'];
    $mk = str_replace('-', ':', $f['key']);
?>
<div class="modal fade" id="modal-<?= $f['key'] ?>" tabindex="-1" data-open-modal="<?= $mk ?>">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" action="index.php?action=<?= $f['action'] ?>" class="modal-content js-recolte-form" novalidate>
            <div class="modal-header"><h5 class="modal-title fw-bold"><?= $f['titre'] ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                <?php if ($s): ?><input type="hidden" name="id" value="<?= $s->getId() ?>"><?php endif; ?>
                <div class="row g-3">
                    <div class="col-md-7 form-group">
                        <label class="form-label fw-semibold">Nom de la saison <span class="text-danger">*</span></label>
                        <input type="text" name="nom" class="form-control" data-rv="texte" data-min="3" data-max="100" value="<?= $val($mk, 'nom', $s ? $s->getNom() : '') ?>" placeholder="Ex : Campagne oléicole 2026-2027">
                    </div>
                    <div class="col-md-5 form-group">
                        <label class="form-label fw-semibold">Culture <span class="text-danger">*</span></label>
                        <input type="text" name="culture" class="form-control" data-rv="lettres" value="<?= $val($mk, 'culture', $s ? $s->getCulture() : '') ?>" placeholder="Ex : Olives">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="form-label fw-semibold">Date de début <span class="text-danger">*</span></label>
                        <input type="date" name="date_debut" class="form-control" data-rv="date-debut" value="<?= $val($mk, 'date_debut', $s ? $s->getDateDebut() : '') ?>">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="form-label fw-semibold">Date de fin <span class="text-danger">*</span></label>
                        <input type="date" name="date_fin" class="form-control" data-rv="date-fin" value="<?= $val($mk, 'date_fin', $s ? $s->getDateFin() : '') ?>">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="form-label fw-semibold">Objectif (tonnes) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="objectif_tonnes" class="form-control" data-rv="nombre" data-min="0.01" data-max="100000" value="<?= $val($mk, 'objectif_tonnes', $s ? $s->getObjectifTonnes() : '') ?>">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="form-label fw-semibold">Statut <span class="text-danger">*</span></label>
                        <?php $stSel = $val($mk, 'statut', $s ? $s->getStatut() : 'planifiee'); ?>
                        <select name="statut" class="form-select" data-rv="choix">
                            <?php foreach (SaisonAgricoleModel::STATUTS as $k => $lib): ?>
                                <option value="<?= $k ?>" <?= $stSel === $k ? 'selected' : '' ?>><?= $lib ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-8 form-group">
                        <label class="form-label fw-semibold">Description</label>
                        <input type="text" name="description" class="form-control" data-rv="optionnel" data-max="255" value="<?= $val($mk, 'description', $s ? $s->getDescription() : '') ?>">
                    </div>
                </div>
                <div class="alert alert-light border small mt-3 mb-0">
                    <i class="bi bi-info-circle me-1"></i>Une saison dure au plus <strong>12 mois</strong>. Seules les saisons <strong>en cours</strong> acceptent des récoltes.
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button><button class="btn btn-agri"><i class="bi bi-check2 me-1"></i>Enregistrer</button></div>
        </form>
    </div>
</div>
<?php endforeach; ?>

<?php
/* ===================== MODALES RÉCOLTES ===================== */
$formsRecolte = [['key' => 'admin_recolte_create-0', 'action' => 'admin_recolte_create', 'titre' => 'Nouvelle récolte', 'recolte' => null]];
foreach ($recoltes as $r) {
    if ($r->estModifiable()) {
        $formsRecolte[] = ['key' => 'admin_recolte_update-' . $r->getId(), 'action' => 'admin_recolte_update', 'titre' => 'Modifier la récolte', 'recolte' => $r];
    }
}
$formRecolteContext = 'back';
foreach ($formsRecolte as $f) {
    require __DIR__ . '/../recoltes/form_recolte_modal.php';
}
?>
<script>window.AP_OPEN_MODAL = <?= json_encode($openModal) ?>;</script>
<script src="public/assets/js/recoltes.js"></script>

