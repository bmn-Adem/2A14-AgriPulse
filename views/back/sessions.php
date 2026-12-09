<link rel="stylesheet" href="public/assets/css/ateliers.css">
<?php
$e = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
$s = $sessionEditee;
$valeur = fn($champ, $defaut) => $e($_POST[$champ] ?? $defaut);
$ouvrirPanneau = $s !== null || !empty($erreurs);
$couleurs = ['proposee' => 'warning text-dark', 'confirmee' => 'success', 'annulee' => 'secondary'];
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

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <form method="GET" class="d-flex flex-wrap gap-2">
            <input type="hidden" name="action" value="admin_sessions">
            <select name="atelier" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                <option value="0">Tous les ateliers</option>
                <?php foreach ($ateliers as $atelier): ?>
                    <option value="<?= $atelier->getId() ?>" <?= $filtres['atelier'] === $atelier->getId() ? 'selected' : '' ?>><?= $e($atelier->getTitre()) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="statut" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                <option value="">Tous les statuts</option>
                <?php foreach (SessionAtelierModel::STATUTS as $cle => $libelle): ?>
                    <option value="<?= $cle ?>" <?= $filtres['statut'] === $cle ? 'selected' : '' ?>><?= $libelle ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <div class="d-flex gap-2">
            <a href="index.php?action=admin_ateliers" class="btn btn-sm btn-outline-success"><i class="bi bi-grid me-1"></i>Catalogue des ateliers</a>
            <button class="btn btn-sm btn-agri" data-bs-toggle="offcanvas" data-bs-target="#panneauSession"><i class="bi bi-plus-lg me-1"></i>Planifier une session</button>
        </div>
    </div>

    <div class="card card-agri p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Date</th><th>Atelier</th><th>Animateur</th><th>Horaire</th><th>Lieu</th><th>Places</th><th>Statut</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($sessions as $session): ?>
                        <tr class="<?= $session->estPassee() ? 'text-muted' : '' ?>">
                            <td class="text-nowrap fw-semibold"><?= date('d/m/Y', strtotime($session->getDateSession())) ?></td>
                            <td><?= $e($session->getAtelierTitre()) ?></td>
                            <td><?= $e($session->getAnimateurNom()) ?></td>
                            <td class="text-nowrap"><?= $session->getHeureDebut() ?> – <?= $session->getHeureFin() ?></td>
                            <td><?= $e($session->getLieu()) ?></td>
                            <td><?= $session->getPlaces() ?></td>
                            <td>
                                <span class="badge bg-<?= $couleurs[$session->getStatut()] ?>"><?= $e($session->getStatutLibelle()) ?></span>
                                <?php if ($session->estPassee()): ?>
                                    <span class="badge bg-light text-muted border">Passée</span>
                                <?php else: ?>
                                    <div class="small text-muted mt-1"><i class="bi bi-hourglass-split me-1"></i><?= $session->getCompteARebours() ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="index.php?action=admin_sessions&edit=<?= $session->getId() ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                <form method="POST" action="index.php?action=admin_session_supprimer" class="d-inline" onsubmit="return confirm('Supprimer cette session ?')">
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= $session->getId() ?>">
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$sessions): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">Aucune session.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="offcanvas offcanvas-end" tabindex="-1" id="panneauSession" data-ouvrir="<?= $ouvrirPanneau ? '1' : '0' ?>" style="width: 440px;">
    <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title fw-bold"><?= $s ? 'Modifier la session' : 'Planifier une session' ?></h5>
        <a href="index.php?action=admin_sessions" class="btn-close"></a>
    </div>
    <div class="offcanvas-body">
        <?php if (!empty($erreurs)): ?>
            <div class="alert alert-danger small">
                <?php foreach ($erreurs as $erreur): ?><div><i class="bi bi-x-circle me-1"></i><?= $e($erreur) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>
        <form method="POST" action="index.php?action=admin_sessions<?= $s ? '&edit=' . $s->getId() : '' ?>" data-validation="session" data-date-initiale="<?= $s ? $s->getDateSession() : '' ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
            <div class="mb-3">
                <label class="form-label fw-semibold">Atelier</label>
                <?php $atelierForm = (int) ($_POST['atelier_id'] ?? ($s ? $s->getAtelierId() : 0)); ?>
                <select name="atelier_id" class="form-select">
                    <option value="">-- Choisir --</option>
                    <?php foreach ($ateliers as $atelier): ?>
                        <option value="<?= $atelier->getId() ?>" data-duree="<?= $atelier->getDureeHeures() ?>" data-capacite="<?= $atelier->getCapaciteMax() ?>" data-actif="<?= $atelier->isActif() ? '1' : '0' ?>"
                            <?= $atelierForm === $atelier->getId() ? 'selected' : '' ?>>
                            <?= $e($atelier->getTitre()) ?> (<?= $atelier->getDureeHeures() ?> h)<?= $atelier->isActif() ? '' : ' - désactivé' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Animateur</label>
                <?php if ($s): ?>
                    <input type="text" class="form-control" value="<?= $e($s->getAnimateurNom()) ?>" disabled>
                <?php else: ?>
                    <?php $animateurForm = (int) ($_POST['animateur_id'] ?? 0); ?>
                    <select name="animateur_id" class="form-select">
                        <option value="">-- Choisir --</option>
                        <?php foreach ($animateurs as $animateur): ?>
                            <option value="<?= $animateur['id'] ?>" <?= $animateurForm === (int) $animateur['id'] ? 'selected' : '' ?>><?= $e($animateur['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>
            <div class="row g-2 mb-3">
                <div class="col-7">
                    <label class="form-label fw-semibold">Date</label>
                    <input type="date" name="date_session" class="form-control" value="<?= $valeur('date_session', $s ? $s->getDateSession() : '') ?>">
                </div>
                <div class="col-5">
                    <label class="form-label fw-semibold">Début</label>
                    <input type="time" name="heure_debut" class="form-control" value="<?= $valeur('heure_debut', $s ? $s->getHeureDebut() : '') ?>">
                </div>
            </div>
            <div class="fin-calculee mb-3">Fin prévue : <strong id="heure-fin">—</strong></div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Lieu</label>
                <input type="text" name="lieu" class="form-control" value="<?= $valeur('lieu', $s ? $s->getLieu() : '') ?>" placeholder="Ex : Ferme Mansouri, Béja">
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Places <span class="text-muted fw-normal small" id="places-max"></span></label>
                <input type="number" name="places" class="form-control" value="<?= $valeur('places', $s ? $s->getPlaces() : '') ?>">
            </div>
            <?php if ($s): ?>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Statut</label>
                    <?php $statutForm = $_POST['statut'] ?? $s->getStatut(); ?>
                    <select name="statut" class="form-select">
                        <?php foreach (SessionAtelierModel::STATUTS as $cle => $libelle): ?>
                            <option value="<?= $cle ?>" <?= $statutForm === $cle ? 'selected' : '' ?>><?= $libelle ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <button type="submit" class="btn btn-agri w-100 mt-2"><?= $s ? 'Enregistrer' : 'Planifier la session' ?></button>
        </form>
    </div>
</div>
<script src="public/assets/js/ateliers.js"></script>
