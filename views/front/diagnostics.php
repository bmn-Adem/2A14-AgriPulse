<?php
$pageTitle = 'Diagnostic des sols — AgriPulse';
require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/spinner.php';
require __DIR__ . '/../includes/navbar.php';

$e = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
?>
<link rel="stylesheet" href="public/assets/css/diagnostics.css">
<main class="flex-grow-1">
    <section class="page-banner" style="background-image: url('public/assets/images/diagnostic.jpg');">
        <div class="container">
            <div class="section-kicker text-warning mb-2">Pôle 05</div>
            <h1 class="fw-bold mb-2">Diagnostic des sols</h1>
            <p class="mb-0 opacity-75">Saisissez vos analyses (pH, humidité, N/P/K) et recevez des recommandations adaptées à votre parcelle.</p>
        </div>
    </section>

    <div class="container py-5">
        <?php if (!empty($_SESSION['flash_success'])): ?>
            <div class="alert alert-success"><?= $e($_SESSION['flash_success']) ?></div>
            <?php unset($_SESSION['flash_success']); ?>
        <?php endif; ?>
        <?php if (!empty($_SESSION['flash_error'])): ?>
            <div class="alert alert-danger"><?= $e($_SESSION['flash_error']) ?></div>
            <?php unset($_SESSION['flash_error']); ?>
        <?php endif; ?>

        <div class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="etape-diag"><span>1</span><h3 class="h6 fw-bold">Analysez votre sol</h3><p class="small text-muted mb-0">Mesurez le pH, l'humidité et les nutriments N, P, K de votre parcelle.</p></div>
            </div>
            <div class="col-md-4">
                <div class="etape-diag"><span>2</span><h3 class="h6 fw-bold">Recevez des conseils</h3><p class="small text-muted mb-0">AgriPulse génère automatiquement des recommandations selon les seuils agronomiques.</p></div>
            </div>
            <div class="col-md-4">
                <div class="etape-diag"><span>3</span><h3 class="h6 fw-bold">Validation par l'expert</h3><p class="small text-muted mb-0">Un expert vérifie votre diagnostic et complète les recommandations.</p></div>
            </div>
        </div>

        <?php if ($estAgriculteur): ?>
            <section id="mes-diagnostics">
                <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
                    <div>
                        <div class="section-kicker mb-1">Mon espace</div>
                        <h2 class="section-title h3 mb-0">Mes diagnostics (<?= count($mesDiagnostics) ?>)</h2>
                    </div>
                    <a href="index.php?action=diagnostic_form" class="btn btn-eco"><i class="bi bi-plus-lg me-1"></i>Nouvelle analyse</a>
                </div>

                <div class="row g-4">
                    <?php foreach ($mesDiagnostics as $d): ?>
                        <div class="col-lg-6">
                            <div class="diag-card">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h3 class="h5 fw-bold mb-0"><?= $e($d->getParcelle()) ?></h3>
                                        <div class="small text-muted">Analyse du <?= date('d/m/Y', strtotime($d->getDateAnalyse())) ?></div>
                                    </div>
                                    <?php if ($d->estValide()): ?>
                                        <span class="badge bg-success"><i class="bi bi-patch-check me-1"></i>Validé par l'expert</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">En attente</span>
                                    <?php endif; ?>
                                </div>

                                <?php require __DIR__ . '/../partials/diagnostic_mesures.php'; ?>

                                <div class="mt-3">
                                    <div class="small fw-semibold mb-2">Recommandations</div>
                                    <?php foreach ($d->getRecommandations() as $reco): ?>
                                        <div class="reco-item priorite-<?= $reco->getPriorite() ?>">
                                            <div class="fw-semibold small"><?= $e($reco->getTitre()) ?> <span class="text-muted fw-normal">· <?= $e($reco->getTypeLibelle()) ?></span></div>
                                            <div class="small text-muted"><?= $e($reco->getDescription()) ?></div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <div class="mt-3">
                                    <a href="index.php?action=diagnostic_rapport&id=<?= $d->getId() ?>" target="_blank" rel="noopener" class="btn btn-sm btn-success"><i class="bi bi-file-earmark-pdf me-1"></i>Rapport PDF</a>
                                </div>

                                <?php if (!$d->estValide()): ?>
                                    <div class="d-flex gap-2 mt-3">
                                        <a href="index.php?action=diagnostic_form&id=<?= $d->getId() ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-pencil me-1"></i>Modifier</a>
                                        <form method="POST" action="index.php?action=diagnostic_supprimer" onsubmit="return confirm('Supprimer ce diagnostic ?')">
                                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                            <input type="hidden" name="id" value="<?= $d->getId() ?>">
                                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i>Supprimer</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (empty($mesDiagnostics)): ?>
                        <div class="col-12 text-muted">Vous n'avez encore saisi aucune analyse de sol.</div>
                    <?php endif; ?>
                </div>
            </section>
        <?php elseif (!isset($_SESSION['user_id'])): ?>
            <div class="cta-agri">
                <div><h2 class="h4 fw-bold mb-1">Votre sol a-t-il besoin d'aide ?</h2><p class="mb-0 opacity-75">Connectez-vous avec un compte agriculteur pour enregistrer vos analyses.</p></div>
                <a href="index.php?action=login" class="btn btn-ocre">Se connecter</a>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php
require __DIR__ . '/../includes/footer.php';
require __DIR__ . '/../includes/scripts.php';
?>