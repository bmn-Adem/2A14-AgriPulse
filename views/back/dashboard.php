<?php
$total = max(1, (int) ($stats['total'] ?? 0));
$repartition = [
    ['label' => 'Agriculteurs',        'value' => (int) ($stats['agriculteurs'] ?? 0), 'color' => 'bg-success'],
    ['label' => 'Clients B2B',         'value' => (int) ($stats['b2b'] ?? 0),          'color' => 'bg-primary'],
    ['label' => 'Clients B2C',         'value' => (int) ($stats['b2c'] ?? 0),          'color' => 'bg-info'],
];
?>
<div class="container-fluid px-4">
    <?php if (!empty($_SESSION['flash_success'])): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="bi bi-check-circle-fill me-2"></i>
            <?= htmlspecialchars($_SESSION['flash_success'], ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <!-- Bandeau de bienvenue -->
    <div class="welcome-banner mb-4">
        <div class="small text-uppercase fw-semibold" style="letter-spacing:.12em;color:#fcd34d">Back-Office AgriPulse</div>
        <h2 class="h3 fw-bold mb-1">Bonjour <?= htmlspecialchars($_SESSION['prenom'] ?? 'Administrateur', ENT_QUOTES, 'UTF-8') ?></h2>
        <p class="mb-0 opacity-75">Voici l'état de la communauté AgriPulse aujourd'hui.</p>
        <svg class="pulse" viewBox="0 0 600 80" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 50 H330 L355 50 L372 12 L392 72 L410 30 L425 50 H600" fill="none" stroke="#4ADE80" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </div>

    <!-- KPIs -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card card-agri p-3 border-start border-4 border-success">
                <div class="text-muted small fw-semibold">Total Utilisateurs</div>
                <div class="fs-3 fw-bold"><?= (int) ($stats['total'] ?? 0) ?></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card card-agri p-3 border-start border-4 border-warning">
                <div class="text-muted small fw-semibold">Dossiers en Attente</div>
                <div class="fs-3 fw-bold text-warning"><?= (int) ($stats['pending'] ?? 0) ?></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card card-agri p-3 border-start border-4 border-primary">
                <div class="text-muted small fw-semibold">Agriculteurs</div>
                <div class="fs-3 fw-bold text-primary"><?= (int) ($stats['agriculteurs'] ?? 0) ?></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card card-agri p-3 border-start border-4 border-info">
                <div class="text-muted small fw-semibold">Clients (B2B + B2C)</div>
                <div class="fs-3 fw-bold text-info"><?= (int) ($stats['b2b'] ?? 0) + (int) ($stats['b2c'] ?? 0) ?></div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Répartition des profils -->
        <div class="col-lg-5">
            <div class="card card-agri p-4 h-100">
                <h2 class="h6 fw-bold mb-3"><i class="bi bi-pie-chart me-2 text-success"></i>Répartition des profils</h2>
                <?php foreach ($repartition as $r): $pct = (int) round($r['value'] * 100 / $total); ?>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span><?= htmlspecialchars($r['label'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="fw-semibold"><?= $r['value'] ?> (<?= $pct ?> %)</span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar <?= $r['color'] ?>" style="width: <?= $pct ?>%"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Dossiers en attente -->
        <div class="col-lg-7">
            <div class="card card-agri p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 fw-bold mb-0"><i class="bi bi-hourglass-split me-2 text-warning"></i>Dossiers à valider</h2>
                    <a href="index.php?action=admin_users" class="btn btn-agri btn-sm">Gérer les utilisateurs</a>
                </div>
                <?php if (empty($pendingUsers)): ?>
                    <p class="text-muted small mb-0">Aucun dossier en attente de vérification.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush small">
                        <?php foreach (array_slice($pendingUsers, 0, 5) as $p): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span>
                                    <span class="fw-semibold"><?= htmlspecialchars($p['prenom'] . ' ' . $p['nom'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="text-muted">— <?= htmlspecialchars($p['email'], ENT_QUOTES, 'UTF-8') ?></span>
                                </span>
                                <span class="badge bg-dark"><?= htmlspecialchars($p['role_libelle'], ENT_QUOTES, 'UTF-8') ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
