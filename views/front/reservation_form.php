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
<style>
    .calendrier-dispo { border: 1px solid #e2e8f0; border-radius: 12px; padding: 1rem; background: #fbfdfb; }
    .calendrier-dispo .titre-mois { font-weight: 700; text-align: center; margin-bottom: .4rem; text-transform: capitalize; }
    .calendrier-dispo .grille { display: grid; grid-template-columns: repeat(7, 1fr); gap: 3px; text-align: center; font-size: .82rem; }
    .calendrier-dispo .entete { color: #64748b; font-weight: 600; font-size: .72rem; }
    .calendrier-dispo .jour { padding: .35rem 0; border-radius: 6px; background: #dcfce7; color: #14532d; cursor: pointer; user-select: none; }
    .calendrier-dispo .jour.passe { background: #f1f5f9; color: #cbd5e1; cursor: default; }
    .calendrier-dispo .jour.reserve { background: #fee2e2; color: #b91c1c; cursor: not-allowed; text-decoration: line-through; }
    .calendrier-dispo .jour.choisi { background: #16a34a; color: #fff; font-weight: 700; }
    .calendrier-dispo .legende { display: inline-block; width: 12px; height: 12px; border-radius: 3px; vertical-align: -1px; }
    .calendrier-dispo .legende.libre { background: #dcfce7; } .calendrier-dispo .legende.reserve { background: #fee2e2; } .calendrier-dispo .legende.choisi { background: #16a34a; }
</style>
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

                <div class="calendrier-dispo mb-4" id="calendrier-dispo">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <span class="fw-semibold"><i class="bi bi-calendar3 me-1"></i>Disponibilité du matériel</span>
                        <span class="small text-muted">
                            <span class="legende libre"></span> Libre
                            <span class="legende reserve ms-2"></span> Réservé
                            <span class="legende choisi ms-2"></span> Votre choix
                        </span>
                    </div>
                    <div class="calendrier-mois row g-3"></div>
                    <div class="small text-muted mt-2">Cliquez sur un jour libre pour la date de début, puis sur un second jour pour la date de fin.</div>
                </div>

                <div class="total-box mb-4">Total à payer : <strong class="total-valeur">—</strong></div>

                <button type="submit" class="btn btn-eco w-100"><?= $r ? 'Enregistrer les modifications' : 'Envoyer la demande de réservation' ?></button>
            </form>
        </div>
    </div>
</main>
<script>window.AP_PERIODES_RESERVEES = <?= json_encode($periodesReservees, JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="public/assets/js/materiels.js"></script>
<script src="public/assets/js/reservations-calendrier.js"></script>
<?php
require __DIR__ . '/../includes/footer.php';
require __DIR__ . '/../includes/scripts.php';
?>