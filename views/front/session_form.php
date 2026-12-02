<?php
$pageTitle = 'Proposer une session — AgriPulse';
require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/spinner.php';
require __DIR__ . '/../includes/navbar.php';

$e = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
$s = $session;
$valeur = fn($champ, $defaut) => $e($_POST[$champ] ?? $defaut);
?>
<link rel="stylesheet" href="public/assets/css/ateliers.css">
<main class="flex-grow-1 py-5">
    <div class="container" style="max-width: 720px;">
        <a href="index.php?action=ateliers#mes-sessions" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Retour aux ateliers</a>
        <div class="card card-agri p-4 p-md-5 mt-3">
            <div class="section-kicker mb-1">Pôle 04 · Ateliers</div>
            <h1 class="h3 fw-bold text-foret mb-4"><?= $s ? 'Modifier ma session' : 'Proposer une session' ?></h1>

            <?php if (!empty($erreurs)): ?>
                <div class="alert alert-danger small">
                    <?php foreach ($erreurs as $erreur): ?><div><i class="bi bi-x-circle me-1"></i><?= $e($erreur) ?></div><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="index.php?action=session_form<?= $s ? '&id=' . $s->getId() : '' ?>" data-validation="session" data-date-initiale="<?= $s ? $s->getDateSession() : '' ?>" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Atelier</label>
                    <select name="atelier_id" class="form-select">
                        <option value="">-- Choisir --</option>
                        <?php foreach ($ateliers as $atelier): ?>
                            <option value="<?= $atelier->getId() ?>" data-duree="<?= $atelier->getDureeHeures() ?>" data-capacite="<?= $atelier->getCapaciteMax() ?>" data-actif="1"
                                <?= $atelierChoisi === $atelier->getId() ? 'selected' : '' ?>>
                                <?= $e($atelier->getTitre()) ?> (<?= $atelier->getDureeHeures() ?> h)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Date</label>
                        <input type="date" name="date_session" class="form-control" min="<?= date('Y-m-d', strtotime('+3 days')) ?>" value="<?= $valeur('date_session', $s ? $s->getDateSession() : '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Heure de début</label>
                        <input type="time" name="heure_debut" class="form-control" value="<?= $valeur('heure_debut', $s ? $s->getHeureDebut() : '') ?>">
                    </div>
                </div>
                <div class="fin-calculee mb-3">Fin prévue : <strong id="heure-fin">—</strong></div>
                <div class="row g-3 mb-4">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Lieu</label>
                        <input type="text" name="lieu" class="form-control" value="<?= $valeur('lieu', $s ? $s->getLieu() : '') ?>" placeholder="Ex : Ferme Mansouri, Béja">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Places <span class="text-muted fw-normal small" id="places-max"></span></label>
                        <input type="number" name="places" class="form-control" value="<?= $valeur('places', $s ? $s->getPlaces() : '') ?>">
                    </div>
                </div>
                <button type="submit" class="btn btn-eco w-100"><?= $s ? 'Enregistrer les modifications' : 'Envoyer ma proposition' ?></button>
            </form>
        </div>
    </div>
</main>
<script src="public/assets/js/ateliers.js"></script>
<?php
require __DIR__ . '/../includes/footer.php';
require __DIR__ . '/../includes/scripts.php';
?>