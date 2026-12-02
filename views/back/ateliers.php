<link rel="stylesheet" href="public/assets/css/ateliers.css">
<?php
$e = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
$a = $atelierEdite;
$valeur = fn($champ, $defaut) => $e($_POST[$champ] ?? $defaut);
$ouvrirPanneau = $a !== null || !empty($erreurs);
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

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div class="btn-group flex-wrap">
            <a href="index.php?action=admin_ateliers" class="btn btn-sm <?= $themeChoisi === '' ? 'btn-dark' : 'btn-outline-dark' ?>">Tous</a>
            <?php foreach (AtelierEcoModel::THEMES as $cle => $theme): ?>
                <a href="index.php?action=admin_ateliers&theme=<?= $cle ?>" class="btn btn-sm <?= $themeChoisi === $cle ? 'btn-dark' : 'btn-outline-dark' ?>">
                    <i class="bi <?= $theme['icone'] ?> me-1"></i><?= $e($theme['libelle']) ?>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="d-flex gap-2">
            <a href="index.php?action=admin_sessions" class="btn btn-sm btn-outline-success"><i class="bi bi-calendar-event me-1"></i>Gérer les sessions</a>
            <button class="btn btn-sm btn-agri" data-bs-toggle="offcanvas" data-bs-target="#panneauAtelier"><i class="bi bi-plus-lg me-1"></i>Nouvel atelier</button>
        </div>
    </div>

    <div class="row g-4">
        <?php foreach ($ateliers as $atelier): ?>
            <div class="col-md-6 col-xl-4">
                <div class="atelier-tuile theme-<?= $atelier->getTheme() ?> <?= $atelier->isActif() ? '' : 'inactif' ?>">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="atelier-pastille"><i class="bi <?= $atelier->getThemeIcone() ?>"></i></span>
                        <?php if (!$atelier->isActif()): ?>
                            <span class="badge bg-secondary">Désactivé</span>
                        <?php else: ?>
                            <span class="badge bg-light text-dark border"><?= $e($atelier->getNiveauLibelle()) ?></span>
                        <?php endif; ?>
                    </div>
                    <h3 class="h6 fw-bold mb-1"><?= $e($atelier->getTitre()) ?></h3>
                    <p class="small text-muted mb-3"><?= $e($atelier->getDescription()) ?></p>
                    <div class="d-flex gap-3 small text-muted mb-3">
                        <span><i class="bi bi-clock me-1"></i><?= $atelier->getDureeHeures() ?> h</span>
                        <span><i class="bi bi-people me-1"></i><?= $atelier->getCapaciteMax() ?> max</span>
                        <span><i class="bi bi-calendar-check me-1"></i><?= $atelier->getNbSessions() ?> à venir</span>
                    </div>
                    <div class="d-flex gap-2 mt-auto">
                        <a href="index.php?action=admin_ateliers&edit=<?= $atelier->getId() ?>" class="btn btn-sm btn-outline-primary flex-grow-1"><i class="bi bi-pencil me-1"></i>Modifier</a>
                        <form method="POST" action="index.php?action=admin_atelier_supprimer" onsubmit="return confirm('Supprimer cet atelier ?')">
                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= $atelier->getId() ?>">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (!$ateliers): ?>
            <div class="col-12 text-muted">Aucun atelier pour ce thème.</div>
        <?php endif; ?>
    </div>
</div>

<div class="offcanvas offcanvas-end" tabindex="-1" id="panneauAtelier" data-ouvrir="<?= $ouvrirPanneau ? '1' : '0' ?>" style="width: 440px;">
    <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title fw-bold"><?= $a ? 'Modifier l\'atelier' : 'Nouvel atelier' ?></h5>
        <a href="index.php?action=admin_ateliers" class="btn-close"></a>
    </div>
    <div class="offcanvas-body">
        <?php if (!empty($erreurs)): ?>
            <div class="alert alert-danger small">
                <?php foreach ($erreurs as $erreur): ?><div><i class="bi bi-x-circle me-1"></i><?= $e($erreur) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>
        <form method="POST" action="index.php?action=admin_ateliers<?= $a ? '&edit=' . $a->getId() : '' ?>" data-validation="atelier" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
            <div class="mb-3">
                <label class="form-label fw-semibold">Titre</label>
                <input type="text" name="titre" class="form-control" value="<?= $valeur('titre', $a ? $a->getTitre() : '') ?>">
            </div>
            <div class="row g-2 mb-3">
                <div class="col-7">
                    <label class="form-label fw-semibold">Thème</label>
                    <?php $themeForm = $_POST['theme'] ?? ($a ? $a->getTheme() : ''); ?>
                    <select name="theme" class="form-select">
                        <option value="">-- Choisir --</option>
                        <?php foreach (AtelierEcoModel::THEMES as $cle => $theme): ?>
                            <option value="<?= $cle ?>" <?= $themeForm === $cle ? 'selected' : '' ?>><?= $e($theme['libelle']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-5">
                    <label class="form-label fw-semibold">Niveau</label>
                    <?php $niveauForm = $_POST['niveau'] ?? ($a ? $a->getNiveau() : ''); ?>
                    <select name="niveau" class="form-select">
                        <option value="">-- Choisir --</option>
                        <?php foreach (AtelierEcoModel::NIVEAUX as $cle => $libelle): ?>
                            <option value="<?= $cle ?>" <?= $niveauForm === $cle ? 'selected' : '' ?>><?= $libelle ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label fw-semibold">Durée (heures)</label>
                    <input type="number" name="duree_heures" class="form-control" value="<?= $valeur('duree_heures', $a ? $a->getDureeHeures() : '') ?>">
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold">Capacité max</label>
                    <input type="number" name="capacite_max" class="form-control" value="<?= $valeur('capacite_max', $a ? $a->getCapaciteMax() : '') ?>">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Description</label>
                <textarea name="description" rows="4" class="form-control"><?= $valeur('description', $a ? $a->getDescription() : '') ?></textarea>
            </div>
            <?php $actifForm = $_SERVER['REQUEST_METHOD'] === 'POST' ? isset($_POST['actif']) : ($a ? $a->isActif() : true); ?>
            <div class="form-check form-switch mb-4">
                <input class="form-check-input" type="checkbox" name="actif" id="actif" <?= $actifForm ? 'checked' : '' ?>>
                <label class="form-check-label" for="actif">Atelier actif (de nouvelles sessions peuvent être planifiées)</label>
            </div>
            <button type="submit" class="btn btn-agri w-100"><?= $a ? 'Enregistrer' : 'Ajouter l\'atelier' ?></button>
        </form>
    </div>
</div>
<script src="public/assets/js/ateliers.js"></script>