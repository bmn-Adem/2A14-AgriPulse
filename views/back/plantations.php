<?php
$h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$couleurStatut = ['semee' => 'secondary', 'en_croissance' => 'success', 'prete' => 'warning', 'recoltee' => 'primary', 'echec' => 'danger'];
?>
<div class="container-fluid px-4">
    <?php foreach (['flash_success' => 'success', 'flash_error' => 'danger'] as $cle => $type): if (!empty($_SESSION[$cle])): ?>
        <div class="alert alert-<?= $type ?> alert-dismissible fade show"><?= $h($_SESSION[$cle]) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php unset($_SESSION[$cle]); endif; endforeach; ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="btn-group">
            <a href="index.php?action=admin_plantations" class="btn btn-agri"><i class="bi bi-tree me-1"></i>Plantations</a>
            <a href="index.php?action=admin_varietes" class="btn btn-outline-primary"><i class="bi bi-journal-bookmark me-1"></i>Catalogue des variétés</a>
        </div>
        <a href="index.php?action=admin_plantation_form" class="btn btn-agri"><i class="bi bi-plus-circle me-1"></i>Nouvelle plantation</a>
    </div>

    <div class="pipeline mb-4">
        <?php foreach (PlantationModel::STATUTS as $cle => $libelle): ?>
            <a href="index.php?action=admin_plantations&statut=<?= $cle ?>" class="pipeline-step <?= $filtres['statut'] === $cle ? 'active' : '' ?>">
                <span class="pipeline-dot bg-<?= $couleurStatut[$cle] ?>"></span>
                <span class="pipeline-label"><?= $libelle ?></span>
                <strong><?= $compteurs[$cle]['nb'] ?></strong>
                <small><?= number_format($compteurs[$cle]['ha'], 1, ',', ' ') ?> ha</small>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-5">
            <div class="card card-agri p-3 h-100">
                <h2 class="h6 fw-bold mb-3"><i class="bi bi-pie-chart me-2 text-success"></i>Surface en culture par famille (ha)</h2>
                <div style="position: relative; height: 260px;"><canvas id="graphe-familles"></canvas></div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card card-agri p-3 h-100">
                <h2 class="h6 fw-bold mb-3"><i class="bi bi-calendar-week me-2 text-warning"></i>Récoltes prévues sur les 6 prochains mois</h2>
                <div style="position: relative; height: 260px;"><canvas id="graphe-mois"></canvas></div>
            </div>
        </div>
    </div>

    <form method="GET" class="row g-2 align-items-end mb-3">
        <input type="hidden" name="action" value="admin_plantations">
        <div class="col-md-4"><input type="text" class="form-control" name="parcelle" placeholder="Rechercher une parcelle..." value="<?= $h($filtres['parcelle']) ?>"></div>
        <div class="col-md-3">
            <select name="variete" class="form-select">
                <option value="0">Toutes les variétés</option>
                <?php foreach ($varietes as $v): ?><option value="<?= $v->getId() ?>" <?= $filtres['variete'] === $v->getId() ? 'selected' : '' ?>><?= $h($v->getNom()) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select name="statut" class="form-select">
                <option value="">Tous les statuts</option>
                <?php foreach (PlantationModel::STATUTS as $k => $lib): ?><option value="<?= $k ?>" <?= $filtres['statut'] === $k ? 'selected' : '' ?>><?= $lib ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2"><button class="btn btn-agri flex-grow-1">Filtrer</button><a class="btn btn-light" href="index.php?action=admin_plantations">×</a></div>
    </form>

    <div class="card card-agri">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light"><tr><th>Parcelle</th><th>Variété</th><th>Agriculteur</th><th>Cycle</th><th>Statut</th><th>Mode</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                <?php if (!$plantations): ?><tr><td colspan="7" class="text-center text-muted py-4">Aucune plantation trouvée.</td></tr><?php endif; ?>
                <?php foreach ($plantations as $p): $av = $p->getAvancement(); ?>
                    <tr>
                        <td><strong><?= $h($p->getParcelle()) ?></strong><div class="small text-muted"><?= number_format($p->getSuperficieHa(), 2, ',', ' ') ?> ha</div></td>
                        <td><?= $h($p->getVarieteNom()) ?><div class="small text-muted"><?= $h(VarieteCultureModel::FAMILLES[$p->getVarieteFamille()] ?? '') ?></div></td>
                        <td class="small"><?= $h($p->getAgriculteurNom()) ?></td>
                        <td style="min-width: 210px;">
                            <div class="d-flex justify-content-between small"><span><?= date('d/m/y', strtotime($p->getDateSemis())) ?></span><span><?= date('d/m/y', strtotime($p->getDateRecoltePrevue())) ?></span></div>
                            <div class="progress" style="height: 6px;"><div class="progress-bar bg-<?= $couleurStatut[$p->getStatut()] ?>" style="width: <?= $av ?>%"></div></div>
                            <div class="small text-muted"><?= $av ?> % du cycle</div>
                        </td>
                        <td>
                            <span class="badge bg-<?= $couleurStatut[$p->getStatut()] ?>"><?= $h($p->getStatutLibelle()) ?></span>
                            <?php if ($p->estEnRetard()): ?>
                                <div><span class="badge bg-danger mt-1"><i class="bi bi-exclamation-triangle me-1"></i>Retard <?= $p->getJoursRetard() ?> j</span></div>
                            <?php endif; ?>
                        </td>
                        <td><?= $p->getModeCulture() === 'bio' ? '<span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-leaf"></i> Bio</span>' : '<span class="small text-muted">Conventionnel</span>' ?></td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-outline-primary" href="index.php?action=admin_plantation_form&id=<?= $p->getId() ?>"><i class="bi bi-pencil"></i></a>
                            <?php if ($p->getStatut() !== 'recoltee'): ?>
                                <form method="POST" action="index.php?action=admin_plantation_delete" class="d-inline" onsubmit="return confirm('Supprimer cette plantation ?')">
                                    <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>"><input type="hidden" name="id" value="<?= $p->getId() ?>">
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            <?php else: ?>
                                <span class="btn btn-sm btn-light disabled" title="Historique conservé"><i class="bi bi-archive"></i></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<link rel="stylesheet" href="public/assets/css/plantations.css">
<script>window.AP_GRAPHIQUES_PLANTATIONS = <?= json_encode($graphiques, JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="public/assets/js/plantations-stats.js"></script>