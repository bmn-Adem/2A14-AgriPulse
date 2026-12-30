<link rel="stylesheet" href="public/assets/css/materiels.css">
<?php
$e = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
$r = $reservationEditee;
$valeur = fn($champ, $defaut) => $e($_POST[$champ] ?? $defaut);
$couleurs = ['en_attente' => 'warning text-dark', 'confirmee' => 'success', 'annulee' => 'secondary'];
?>
<div class="container-fluid px-4">
    <?php if (!empty($_SESSION['flash_success'])): ?>
        <div class="alert alert-success"><?= $e($_SESSION['flash_success']) ?></div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>
    <?php if (!empty($_SESSION['flash_error'])): ?>
        <div class="alert alert-danger"><?= $e($_SESSION['flash_error']) ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <ul class="nav nav-tabs mb-4">
        <li class="nav-item"><a class="nav-link" href="index.php?action=admin_materiels"><i class="bi bi-tools me-1"></i>Matériels</a></li>
        <li class="nav-item"><a class="nav-link active" href="index.php?action=admin_reservations"><i class="bi bi-calendar-check me-1"></i>Réservations</a></li>
    </ul>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card card-agri p-4">
                <h2 class="h5 fw-bold mb-3"><?= $r ? 'Modifier la réservation' : 'Nouvelle réservation' ?></h2>

                <div class="erreurs-js alert alert-danger d-none"></div>
                <?php if (!empty($erreurs)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($erreurs as $erreur): ?><li><?= $e($erreur) ?></li><?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="index.php?action=admin_reservations<?= $r ? '&edit=' . $r->getId() : '' ?>" onsubmit="return validerReservation(this)" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">

                    <?php if ($r): ?>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Agriculteur</label>
                            <input type="text" class="form-control" value="<?= $e($r->getClientNom()) ?>" disabled>
                        </div>
                    <?php else: ?>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Agriculteur</label>
                            <?php $userChoisi = (int) ($_POST['user_id'] ?? 0); ?>
                            <select name="user_id" class="form-select">
                                <option value="">-- Choisir --</option>
                                <?php foreach ($agriculteurs as $agriculteur): ?>
                                    <option value="<?= $agriculteur['id'] ?>" <?= $userChoisi === (int) $agriculteur['id'] ? 'selected' : '' ?>><?= $e($agriculteur['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Matériel</label>
                        <?php $materielChoisi = (int) ($_POST['materiel_id'] ?? ($r ? $r->getMaterielId() : 0)); ?>
                        <select name="materiel_id" class="form-select" onchange="calculerTotal(this.form)">
                            <option value="">-- Choisir --</option>
                            <?php foreach ($materiels as $materiel): ?>
                                <option value="<?= $materiel->getId() ?>" data-prix="<?= $materiel->getPrixJour() ?>" data-etat="<?= $materiel->getEtat() ?>" <?= $materielChoisi === $materiel->getId() ? 'selected' : '' ?>>
                                    <?= $e($materiel->getNom()) ?> (<?= $materiel->getPrixJour() ?> DT/j)<?= $materiel->estDisponible() ? '' : ' - maintenance' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Du</label>
                            <input type="date" name="date_debut" class="form-control" value="<?= $valeur('date_debut', $r ? $r->getDateDebut() : '') ?>" onchange="calculerTotal(this.form)">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Au</label>
                            <input type="date" name="date_fin" class="form-control" value="<?= $valeur('date_fin', $r ? $r->getDateFin() : '') ?>" onchange="calculerTotal(this.form)">
                        </div>
                    </div>
                    <?php if ($r): ?>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Statut</label>
                            <?php $statutChoisi = $_POST['statut'] ?? $r->getStatut(); ?>
                            <select name="statut" class="form-select">
                                <?php foreach (ReservationModel::STATUTS as $cle => $libelle): ?>
                                    <option value="<?= $cle ?>" <?= $statutChoisi === $cle ? 'selected' : '' ?>><?= $libelle ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Commentaire</label>
                        <textarea name="commentaire" class="form-control" rows="2"><?= $valeur('commentaire', $r ? $r->getCommentaire() : '') ?></textarea>
                    </div>

                    <div class="total-box mb-3">Total : <strong class="total-valeur">—</strong></div>

                    <button type="submit" class="btn btn-agri w-100"><?= $r ? 'Enregistrer les modifications' : 'Ajouter la réservation' ?></button>
                    <?php if ($r): ?>
                        <a href="index.php?action=admin_reservations" class="btn btn-light w-100 mt-2">Annuler</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card card-agri p-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 fw-bold mb-0">Réservations (<?= count($reservations) ?>)</h2>
                    <form method="GET">
                        <input type="hidden" name="action" value="admin_reservations">
                        <select name="statut" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Tous les statuts</option>
                            <?php foreach (ReservationModel::STATUTS as $cle => $libelle): ?>
                                <option value="<?= $cle ?>" <?= $filtreStatut === $cle ? 'selected' : '' ?>><?= $libelle ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Matériel</th><th>Agriculteur</th><th>Période</th><th>Total</th><th>Statut</th><th class="text-end">Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reservations as $reservation): ?>
                                <tr>
                                    <td class="fw-semibold"><?= $e($reservation->getMaterielNom()) ?></td>
                                    <td><?= $e($reservation->getClientNom()) ?></td>
                                    <td class="small">
                                        <?= date('d/m/Y', strtotime($reservation->getDateDebut())) ?> → <?= date('d/m/Y', strtotime($reservation->getDateFin())) ?>
                                        <div class="text-muted"><?= $reservation->getNbJours() ?> jour(s)</div>
                                    </td>
                                    <td class="fw-semibold"><?= number_format($reservation->getPrixTotal(), 2, ',', ' ') ?> DT</td>
                                    <td>
                                        <span class="badge bg-<?= $couleurs[$reservation->getStatut()] ?>"><?= $e($reservation->getStatutLibelle()) ?></span>
                                        <?php if ($reservation->estEnCours()): ?>
                                            <span class="badge bg-info text-dark"><i class="bi bi-truck me-1"></i>En cours</span>
                                        <?php elseif ($reservation->getStatut() === 'confirmee' && $reservation->getJoursAvantDebut() > 0): ?>
                                            <div class="small text-muted">Dans <?= $reservation->getJoursAvantDebut() ?> jour(s)</div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <?php if ($reservation->getStatut() === 'confirmee'): ?>
                                            <a href="index.php?action=reservation_facture&id=<?= $reservation->getId() ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success" title="Facture PDF"><i class="bi bi-receipt"></i></a>
                                        <?php endif; ?>
                                        <a href="index.php?action=admin_reservations&edit=<?= $reservation->getId() ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                        <form method="POST" action="index.php?action=admin_reservation_supprimer" class="d-inline" onsubmit="return confirm('Supprimer cette réservation ?')">
                                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                            <input type="hidden" name="id" value="<?= $reservation->getId() ?>">
                                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($reservations)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-4">Aucune réservation.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="public/assets/js/materiels.js"></script>