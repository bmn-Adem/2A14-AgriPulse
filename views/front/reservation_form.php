<?php
$pageTitle = 'Réserver du matériel — AgriPulse';
require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/spinner.php';
require __DIR__ . '/../includes/navbar.php';

$e = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
$r = $reservation;
$valeur = fn($champ, $defaut) => $e($_POST[$champ] ?? $defaut);
?>
<link rel="stylesheet" href="public/assets/css/materiels.css">
<main class="flex-grow-1 py-5">
    <div class="container" style="max-width: 720px;">
        <a href="index.php?action=materiels" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Retour au catalogue</a>
        <div class="card card-agri p-4 p-md-5 mt-3">
            <div class="section-kicker mb-1">Pôle 03 · Équipements</div>
            <h1 class="h3 fw-bold text-foret mb-4"><?= $r ? 'Modifier ma réservation' : 'Réserver du matériel' ?></h1>

            <div class="erreurs-js alert alert-danger d-none"></div>
            <?php if (!empty($erreurs)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($erreurs as $erreur): ?><li><?= $e($erreur) ?></li><?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="index.php?action=reservation_form<?= $r ? '&id=' . $r->getId() : '' ?>" onsubmit="return validerReservation(this)" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">

                <div class="mb-3">
                    <label class="form-label fw-semibold">Matériel</label>
                    <select name="materiel_id" class="form-select" onchange="calculerTotal(this.form)">
                        <option value="">-- Choisir --</option>
                        <?php foreach ($materiels as $materiel): ?>
                            <option value="<?= $materiel->getId() ?>" data-prix="<?= $materiel->getPrixJour() ?>" data-etat="<?= $materiel->getEtat() ?>"
                                <?= $materielChoisi === $materiel->getId() ? 'selected' : '' ?> <?= $materiel->estDisponible() ? '' : 'disabled' ?>>
                                <?= $e($materiel->getNom()) ?> — <?= $materiel->getPrixJour() ?> DT/jour<?= $materiel->estDisponible() ? '' : ' (maintenance)' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Date de début</label>
                        <input type="date" name="date_debut" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= $valeur('date_debut', $r ? $r->getDateDebut() : '') ?>" onchange="calculerTotal(this.form)">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Date de fin</label>
                        <input type="date" name="date_fin" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= $valeur('date_fin', $r ? $r->getDateFin() : '') ?>" onchange="calculerTotal(this.form)">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Commentaire <span class="text-muted fw-normal">(facultatif)</span></label>
                    <textarea name="commentaire" class="form-control" rows="2" placeholder="Ex : labour de la parcelle Nord"><?= $valeur('commentaire', $r ? $r->getCommentaire() : '') ?></textarea>
                </div>

                <div class="total-box mb-4">Total à payer : <strong class="total-valeur">—</strong></div>

                <button type="submit" class="btn btn-eco w-100"><?= $r ? 'Enregistrer les modifications' : 'Envoyer la demande de réservation' ?></button>
            </form>
        </div>
    </div>
</main>
<script src="public/assets/js/materiels.js"></script>
<?php
require __DIR__ . '/../includes/footer.php';
require __DIR__ . '/../includes/scripts.php';
?>



