<?php
$pageTitle = ($plantation === null ? 'Nouvelle plantation' : 'Mettre à jour ma plantation') . ' — AgriPulse';
require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/spinner.php';
require __DIR__ . '/../includes/navbar.php';
$agriculteurs = null;
?>
<link rel="stylesheet" href="public/assets/css/plantations.css">
<main class="flex-grow-1 py-5">
    <div class="container" style="max-width: 980px;">
        <a href="index.php?action=plantations#mes-cultures" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Retour à mon calendrier</a>
        <div class="card card-agri p-4 p-md-5 mt-3">
            <div class="section-kicker mb-1">Pôle 02 · Cultures</div>
            <h1 class="h3 fw-bold text-foret mb-1"><?= $plantation === null ? 'Nouvelle plantation' : 'Mettre à jour : ' . htmlspecialchars($plantation->getVarieteNom() . ' — ' . $plantation->getParcelle(), ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="text-muted mb-4">Choisissez une variété : AgriPulse vérifie la période de semis et calcule votre date de récolte.</p>
            <form method="POST" action="index.php?action=plantation_form<?= $plantation ? '&id=' . $plantation->getId() : '' ?>" class="js-form-plantation" novalidate>
                <?php require __DIR__ . '/../plantations/champs_plantation.php'; ?>
                <div class="d-flex gap-2 mt-4">
                    <button class="btn btn-eco"><i class="bi bi-check2-circle me-1"></i>Enregistrer</button>
                    <a href="index.php?action=plantations#mes-cultures" class="btn btn-light">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</main>
<script src="public/assets/js/plantations.js"></script>
<?php
require __DIR__ . '/../includes/footer.php';
require __DIR__ . '/../includes/scripts.php';
?>
