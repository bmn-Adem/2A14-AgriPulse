<link rel="stylesheet" href="public/assets/css/diagnostics.css">
<?php
$e = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
$couleursPh = ['Acide' => 'danger', 'Neutre' => 'success', 'Basique' => 'primary'];
?>
<div class="container-fluid px-4">
    <?php if (!empty($_SESSION['flash_success'])): ?>
        <div class="alert alert-success"><?= $e($_SESSION['flash_success']) ?></div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>
    <?php if (!empty($_SESSION['flash_error'])): ?>
        <div class="alert alert-danger"><?= $e($_SESSION['flash_error']) ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="kpi-diag">
                <i class="bi bi-clipboard2-pulse"></i>
                <div><div class="kpi-valeur"><?= $compteurs['total'] ?></div><div class="kpi-label">Analyses de sol</div></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="kpi-diag attente">
                <i class="bi bi-hourglass-split"></i>
                <div><div class="kpi-valeur"><?= $compteurs['en_attente'] ?></div><div class="kpi-label">À valider par l'expert</div></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="kpi-diag valide">
                <i class="bi bi-patch-check"></i>
                <div><div class="kpi-valeur"><?= $compteurs['valide'] ?></div><div class="kpi-label">Diagnostics validés</div></div>
            </div>
        </div>
    </div>

    <div class="card card-agri p-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <form method="GET" class="d-flex flex-wrap gap-2">
                <input type="hidden" name="action" value="admin_diagnostics">
                <input type="text" name="recherche" class="form-control form-control-sm" placeholder="Parcelle ou agriculteur" value="<?= $e($filtres['recherche']) ?>">
                <select name="statut" class="form-select form-select-sm" style="width: auto;">
                    <option value="">Tous les statuts</option>
                    <?php foreach (DiagnosticModel::STATUTS as $cle => $libelle): ?>
                        <option value="<?= $cle ?>" <?= $filtres['statut'] === $cle ? 'selected' : '' ?>><?= $libelle ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-search"></i></button>
            </form>
            <a href="index.php?action=admin_diagnostic_form" class="btn btn-agri btn-sm"><i class="bi bi-plus-lg me-1"></i>Nouveau diagnostic</a>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Parcelle</th><th>Agriculteur</th><th>Date</th><th>pH</th><th>Humidité</th><th>N / P / K</th><th>Recos</th><th>Statut</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($diagnostics as $diagnostic): ?>
                        <tr>
                            <td class="fw-semibold"><?= $e($diagnostic->getParcelle()) ?></td>
                            <td><?= $e($diagnostic->getAgriculteurNom()) ?></td>
                            <td><?= date('d/m/Y', strtotime($diagnostic->getDateAnalyse())) ?></td>
                            <td><span class="badge bg-<?= $couleursPh[$diagnostic->getEtatPh()] ?>-subtle text-<?= $couleursPh[$diagnostic->getEtatPh()] ?>-emphasis"><?= $diagnostic->getPh() ?> · <?= $diagnostic->getEtatPh() ?></span></td>
                            <td><?= $diagnostic->getHumidite() ?> %</td>
                            <td class="small"><?= $diagnostic->getAzote() ?> / <?= $diagnostic->getPhosphore() ?> / <?= $diagnostic->getPotassium() ?></td>
                            <td><span class="badge rounded-pill bg-secondary"><?= $diagnostic->getNbRecommandations() ?></span></td>
                            <td>
                                <?php if ($diagnostic->estValide()): ?>
                                    <span class="badge bg-success"><i class="bi bi-check2 me-1"></i>Validé</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">En attente</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="index.php?action=admin_diagnostic_voir&id=<?= $diagnostic->getId() ?>" class="btn btn-sm btn-outline-success" title="Recommandations"><i class="bi bi-eye"></i></a>
                                <a href="index.php?action=admin_diagnostic_form&id=<?= $diagnostic->getId() ?>" class="btn btn-sm btn-outline-primary" title="Modifier"><i class="bi bi-pencil"></i></a>
                                <form method="POST" action="index.php?action=admin_diagnostic_supprimer" class="d-inline" onsubmit="return confirm('Supprimer ce diagnostic et ses recommandations ?')">
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= $diagnostic->getId() ?>">
                                    <button class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($diagnostics)): ?>
                        <tr><td colspan="9" class="text-center text-muted py-4">Aucun diagnostic trouvé.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>