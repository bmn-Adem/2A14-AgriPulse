<?php
$h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$familleActive = $_GET['famille'] ?? '';
$gouttes = ['faible' => 1, 'moyen' => 2, 'eleve' => 3];
?>
<div class="container-fluid px-4">
    <?php foreach (['flash_success' => 'success', 'flash_error' => 'danger'] as $cle => $type): if (!empty($_SESSION[$cle])): ?>
        <div class="alert alert-<?= $type ?> alert-dismissible fade show"><?= $h($_SESSION[$cle]) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php unset($_SESSION[$cle]); endif; endforeach; ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="btn-group">
            <a href="index.php?action=admin_plantations" class="btn btn-outline-primary"><i class="bi bi-tree me-1"></i>Plantations</a>
            <a href="index.php?action=admin_varietes" class="btn btn-agri"><i class="bi bi-journal-bookmark me-1"></i>Catalogue des variétés</a>
        </div>
        <a href="index.php?action=admin_variete_form" class="btn btn-agri"><i class="bi bi-plus-circle me-1"></i>Nouvelle variété</a>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-4">
        <a href="index.php?action=admin_varietes" class="chip <?= $familleActive === '' ? 'active' : '' ?>">Toutes</a>
        <?php foreach (VarieteCultureModel::FAMILLES as $k => $lib): ?>
            <a href="index.php?action=admin_varietes&famille=<?= $k ?>" class="chip <?= $familleActive === $k ? 'active' : '' ?>"><?= $lib ?></a>
        <?php endforeach; ?>
    </div>

    <div class="row g-3">
        <?php if (!$varietes): ?><div class="col-12 text-muted">Aucune variété dans cette famille.</div><?php endif; ?>
        <?php foreach ($varietes as $v): ?>
            <div class="col-md-6 col-xl-4">
                <div class="variete-card h-100">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <span class="badge bg-success-subtle text-success mb-1"><?= $h($v->getFamilleLibelle()) ?></span>
                            <h3 class="h6 fw-bold mb-0"><?= $h($v->getNom()) ?></h3>
                        </div>
                        <span class="text-info" title="Besoin en eau : <?= $h($v->getBesoinEauLibelle()) ?>">
                            <?= str_repeat('<i class="bi bi-droplet-fill"></i>', $gouttes[$v->getBesoinEau()]) ?><?= str_repeat('<i class="bi bi-droplet text-muted"></i>', 3 - $gouttes[$v->getBesoinEau()]) ?>
                        </span>
                    </div>
                    <div class="calendrier my-3">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <span class="<?= $v->accepteSemisEnMois($m) ? 'on' : '' ?>" title="<?= VarieteCultureModel::MOIS[$m] ?>"><?= mb_substr(VarieteCultureModel::MOIS[$m], 0, 1) ?></span>
                        <?php endfor; ?>
                    </div>
                    <div class="small text-muted mb-3">
                        <i class="bi bi-hourglass-split me-1"></i>Cycle : <strong><?= $v->getDureeCycleJours() ?> jours</strong> ·
                        <i class="bi bi-tree ms-1 me-1"></i><?= $v->getNbPlantations() ?> plantation(s)
                    </div>
                    <div class="d-flex gap-2">
                        <a href="index.php?action=admin_variete_form&id=<?= $v->getId() ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil me-1"></i>Modifier</a>
                        <form method="POST" action="index.php?action=admin_variete_delete" class="ms-auto" onsubmit="return confirm('Supprimer cette variété ?')">
                            <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>"><input type="hidden" name="id" value="<?= $v->getId() ?>">
                            <button class="btn btn-sm btn-outline-danger" <?= $v->getNbPlantations() > 0 ? 'title="Utilisée par des plantations"' : '' ?>><i class="bi bi-trash"></i></button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<link rel="stylesheet" href="public/assets/css/plantations.css">
