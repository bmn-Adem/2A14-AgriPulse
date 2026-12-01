<?php
$adminName = trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? ''));
?>
<header class="admin-topbar d-flex justify-content-between align-items-center px-4 py-3">
    <h1 class="h5 fw-bold mb-0 text-dark"><?= htmlspecialchars($pageTitle ?? 'Back-Office', ENT_QUOTES, 'UTF-8') ?></h1>
    <div class="d-flex align-items-center gap-3">
        <span class="small text-muted">
            <i class="bi bi-person-circle me-1 text-success"></i>
            <?= htmlspecialchars($adminName !== '' ? $adminName : 'Administrateur', ENT_QUOTES, 'UTF-8') ?>
            <span class="badge bg-success ms-1">Admin</span>
        </span>
        <a href="index.php?action=home" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-house me-1"></i>Front-Office
        </a>
    </div>
</header>
