<?php $navOverlay = $navOverlay ?? false; ?>
<nav class="navbar navbar-expand-lg navbar-dark navbar-agri <?= $navOverlay ? 'navbar-overlay fixed-top' : 'sticky-top' ?>" id="mainNavbar">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="index.php?action=home">
            <img src="public/assets/images/logo-embleme.png" alt="Logo AgriPulse" class="brand-emblem">
            <span class="brand-word">Agri<span>Pulse</span></span>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-3">
                <li class="nav-item">
                    <a class="nav-link <?= $currentAction === 'home' ? 'active' : '' ?>" href="index.php?action=home">Accueil</a>
                </li>
                <li class="nav-item"><a class="nav-link" href="index.php?action=home#modules">Nos pôles</a></li>
                <li class="nav-item"><a class="nav-link <?= $currentAction === 'recoltes' ? 'active' : '' ?>" href="index.php?action=recoltes">Récoltes</a></li>
                <li class="nav-item"><a class="nav-link <?= in_array($currentAction, ['plantations', 'plantation_form'], true) ? 'active' : '' ?>" href="index.php?action=plantations">Cultures</a></li>
                <li class="nav-item"><a class="nav-link <?= in_array($currentAction, ['materiels', 'reservation_form'], true) ? 'active' : '' ?>" href="index.php?action=materiels">Équipements</a></li>
                <li class="nav-item"><a class="nav-link <?= in_array($currentAction, ['ateliers', 'session_form'], true) ? 'active' : '' ?>" href="index.php?action=ateliers">Ateliers</a></li>
                <li class="nav-item"><a class="nav-link <?= in_array($currentAction, ['diagnostics', 'diagnostic_form'], true) ? 'active' : '' ?>" href="index.php?action=diagnostics">Diagnostic</a></li>
                <li class="nav-item"><a class="nav-link" href="index.php?action=home#profils">Profils</a></li>
                <?php if ($isAuth && $userRole === 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?action=admin_dashboard"><i class="bi bi-shield-lock me-1"></i>Back-Office</a>
                    </li>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <?php if ($isAuth): ?>
                    <span class="user-chip">
                        <i class="bi bi-person-circle me-1"></i>
                        <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <a href="index.php?action=logout" class="btn btn-glass btn-sm">
                        <i class="bi bi-box-arrow-right me-1"></i>Déconnexion
                    </a>
                <?php else: ?>
                    <a href="index.php?action=login" class="btn btn-glass btn-sm">Connexion</a>
                    <a href="index.php?action=register" class="btn btn-ocre btn-sm">Créer un compte</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
