<?php
$currentPage = $currentPage ?? '';
$modules = [
    ['icon' => 'bi-basket',          'label' => 'Récoltes & Rendements', 'action' => 'admin_recoltes', 'page' => 'recoltes'],
    ['icon' => 'bi-tree',            'label' => 'Cultures & Plantations', 'action' => 'admin_plantations', 'page' => 'plantations'],
    ['icon' => 'bi-tools',           'label' => 'Équipements Agricoles', 'action' => 'admin_materiels', 'page' => 'materiels'],
    ['icon' => 'bi-easel',           'label' => 'Ateliers Écologiques', 'action' => 'admin_ateliers', 'page' => 'ateliers'],
    ['icon' => 'bi-moisture',        'label' => 'Diagnostic des Sols', 'action' => 'admin_diagnostics', 'page' => 'diagnostics'],
];
?>
<aside class="admin-sidebar d-flex flex-column flex-shrink-0">
    <a href="index.php?action=admin_dashboard" class="brand d-flex align-items-center gap-2 px-3 pt-4 pb-2">
        <img src="public/assets/images/logo-embleme.png" alt="Logo AgriPulse" class="brand-emblem">
        <span class="label brand-word">Agri<span>Pulse</span></span>
    </a>
    <div class="px-3 pb-3"><span class="badge badge-admin">ADMINISTRATION</span></div>

    <div class="nav-section">Pilotage</div>
    <nav class="nav flex-column">
        <a class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>" href="index.php?action=admin_dashboard">
            <i class="bi bi-speedometer2 me-2"></i><span class="label">Tableau de bord</span>
        </a>
        <a class="nav-link <?= $currentPage === 'users' ? 'active' : '' ?>" href="index.php?action=admin_users">
            <i class="bi bi-people me-2"></i><span class="label">Utilisateurs</span>
        </a>
    </nav>

    <div class="nav-section">Modules</div>
    <nav class="nav flex-column">
        <?php foreach ($modules as $m): ?>
            <?php if (!empty($m['action'])): ?>
                <a class="nav-link <?= $currentPage === $m['page'] ? 'active' : '' ?>" href="index.php?action=<?= $m['action'] ?>">
                    <i class="bi <?= $m['icon'] ?> me-2"></i><span class="label"><?= htmlspecialchars($m['label'], ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            <?php else: ?>
                <span class="nav-link disabled" title="Module en cours de développement">
                    <i class="bi <?= $m['icon'] ?> me-2"></i><span class="label"><?= htmlspecialchars($m['label'], ENT_QUOTES, 'UTF-8') ?></span>
                </span>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <nav class="nav flex-column mt-auto mb-3">
        <a class="nav-link" href="index.php?action=home">
            <i class="bi bi-arrow-left-circle me-2"></i><span class="label">Retour au Front-Office</span>
        </a>
        <a class="nav-link" href="index.php?action=logout">
            <i class="bi bi-box-arrow-right me-2"></i><span class="label">Déconnexion</span>
        </a>
    </nav>
</aside>