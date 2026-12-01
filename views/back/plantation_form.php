<div class="container-fluid px-4">
    <a href="index.php?action=admin_plantations" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Retour aux plantations</a>
    <div class="card card-agri p-4 mt-3" style="max-width: 980px;">
        <h2 class="h5 fw-bold mb-1"><?= $plantation === null ? 'Enregistrer une plantation' : 'Plantation n°' . $plantation->getId() ?></h2>
        <p class="text-muted small mb-4">Les champs marqués * sont obligatoires. La date de récolte est calculée à partir du cycle de la variété.</p>
        <form method="POST" action="index.php?action=admin_plantation_form<?= $plantation ? '&id=' . $plantation->getId() : '' ?>" class="js-form-plantation" novalidate>
            <?php require __DIR__ . '/../plantations/champs_plantation.php'; ?>
            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-agri"><i class="bi bi-save me-1"></i>Enregistrer</button>
                <a href="index.php?action=admin_plantations" class="btn btn-light">Annuler</a>
            </div>
        </form>
    </div>
</div>
<script src="public/assets/js/plantations.js"></script>
