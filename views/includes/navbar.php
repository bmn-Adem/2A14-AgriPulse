<nav class="navbar navbar-expand-lg navbar-dark navbar-agri shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php?action=home">
            <i class="bi bi-flower1 fs-4 text-warning"></i>
            <span>AgriPulse</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= $currentAction === 'home' ? 'active fw-semibold' : '' ?>" href="index.php?action=home">
                        <i class="bi bi-house-door me-1"></i>Accueil
                    </a>
                </li>
                <?php if ($isAuth && $userRole === 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= str_starts_with($currentAction, 'admin') ? 'active fw-semibold' : '' ?>" href="index.php?action=admin_dashboard">
                            <i class="bi bi-shield-lock me-1"></i>Back-Office Admin
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <?php if ($isAuth): ?>
                    <span class="badge bg-light text-dark py-2 px-3">
                        <i class="bi bi-person-circle me-1 text-success"></i>
                        <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>
                        <span class="text-muted">(<?= htmlspecialchars($_SESSION['role_libelle'] ?? $userRole, ENT_QUOTES, 'UTF-8') ?>)</span>
                    </span>
                    <a href="index.php?action=logout" class="btn btn-outline-light btn-sm">
                        <i class="bi bi-box-arrow-right me-1"></i>Déconnexion
                    </a>
                <?php else: ?>
                    <a href="index.php?action=login" class="btn btn-outline-light btn-sm">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Connexion
                    </a>
                    <a href="index.php?action=register" class="btn btn-warning btn-sm fw-semibold text-dark">
                        <i class="bi bi-person-plus me-1"></i>Créer un compte
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
