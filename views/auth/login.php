<?php
$pageTitle = 'Connexion — AgriPulse';
require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/spinner.php';
require __DIR__ . '/../includes/navbar.php';
?>
<main class="flex-grow-1 py-5">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-xl-10">
            <div class="auth-shell row g-0">
                <div class="col-lg-6 d-none d-lg-flex">
                    <div class="auth-visual w-100" style="background-image:url('public/assets/images/irrigation.jpg')">
                        <img src="public/assets/images/logo-agripulse-blanc.png" alt="AgriPulse" class="auth-logo">
                        <h2 class="fw-bold mb-2">Bon retour parmi nous</h2>
                        <p class="mb-0 opacity-75">Suivez vos parcelles, vos récoltes et vos réservations de matériel en un coup d'œil.</p>
                    </div>
                </div>
                <div class="col-lg-6">
            <div class="auth-form">
                <div class="mb-4">
                    <div class="section-kicker mb-1">Espace sécurisé</div>
                    <h3 class="fw-bold text-foret mb-1">Connexion</h3>
                    <p class="text-muted small mb-0">Accédez à votre espace AgriPulse</p>
                </div>

                <?php if (!empty($_SESSION['flash_success'])): ?>
                    <div class="alert alert-success small">
                        <i class="bi bi-check-circle-fill me-1"></i>
                        <?= htmlspecialchars($_SESSION['flash_success'], ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <?php unset($_SESSION['flash_success']); ?>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger small">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $err): ?>
                                <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="index.php?action=login" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                    <div class="form-group mb-3">
                        <label class="form-label fw-semibold">Adresse Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" data-validate="email"
                               value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               placeholder="exemple@agripulse.tn" required>
                    </div>

                    <div class="form-group mb-4">
                        <label class="form-label fw-semibold">Mot de passe <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                    </div>

                    <button type="submit" class="btn btn-agri w-100 py-2 fw-semibold">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Se connecter
                    </button>
                </form>

                <hr class="my-4">
                <p class="text-center small text-muted mb-0">
                    Pas encore de compte ?
                    <a href="index.php?action=register" class="fw-semibold text-eco text-decoration-none">Créer un compte</a>
                </p>
            </div>
                </div>
            </div>
        </div>
    </div>
</div>
</main>
<?php
require __DIR__ . '/../includes/footer.php';
require __DIR__ . '/../includes/scripts.php';
?>



