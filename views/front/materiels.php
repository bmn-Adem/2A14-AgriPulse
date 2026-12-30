<?php
$pageTitle = 'Équipements partagés — AgriPulse';
require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/spinner.php';
require __DIR__ . '/../includes/navbar.php';

$e = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
$icones = ['tracteur' => 'bi-truck-front', 'irrigation' => 'bi-droplet', 'recolte' => 'bi-basket', 'outillage' => 'bi-tools', 'transport' => 'bi-truck'];
$couleurs = ['en_attente' => 'warning text-dark', 'confirmee' => 'success', 'annulee' => 'secondary'];
?>
<link rel="stylesheet" href="public/assets/css/materiels.css">
<main class="flex-grow-1">
    <section class="page-banner" style="background-image: url('public/assets/images/equipements.jpg');">
        <div class="container">
            <div class="section-kicker text-warning mb-2">Pôle 03</div>
            <h1 class="fw-bold mb-2">Équipements partagés</h1>
            <p class="mb-0 opacity-75">Louez le matériel agricole entre exploitants : moins de dépenses, moins de gaspillage.</p>
        </div>
    </section>

    <div class="container py-5">
        <?php if (!empty($_SESSION['flash_success'])): ?>
            <div class="alert alert-success"><?= $e($_SESSION['flash_success']) ?></div>
            <?php unset($_SESSION['flash_success']); ?>
        <?php endif; ?>
        <?php if (!empty($_SESSION['flash_error'])): ?>
            <div class="alert alert-danger"><?= $e($_SESSION['flash_error']) ?></div>
            <?php unset($_SESSION['flash_error']); ?>
        <?php endif; ?>

        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <div class="section-kicker mb-1">Catalogue</div>
                <h2 class="section-title h3 mb-0">Matériel disponible à la location</h2>
            </div>
            <form method="GET" class="d-flex gap-2">
                <input type="hidden" name="action" value="materiels">
                <select name="categorie" class="form-select" onchange="this.form.submit()">
                    <option value="">Toutes les catégories</option>
                    <?php foreach (MaterielModel::CATEGORIES as $cle => $libelle): ?>
                        <option value="<?= $cle ?>" <?= $categorie === $cle ? 'selected' : '' ?>><?= $libelle ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <div class="row g-4 mb-5">
            <?php foreach ($materiels as $materiel): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="materiel-card <?= $materiel->estDisponible() ? '' : 'indisponible' ?>">
                        <div class="materiel-icone"><i class="bi <?= $icones[$materiel->getCategorie()] ?? 'bi-gear' ?>"></i></div>
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <h3 class="h6 fw-bold mb-0"><?= $e($materiel->getNom()) ?></h3>
                            <span class="badge bg-light text-dark border"><?= $e($materiel->getCategorieLibelle()) ?></span>
                        </div>
                        <div class="small text-muted mb-2"><i class="bi bi-geo-alt me-1"></i><?= $e($materiel->getLocalisation()) ?></div>
                        <p class="small text-muted"><?= $e($materiel->getDescription() ?? '') ?></p>
                        <div class="d-flex justify-content-between align-items-center mt-auto">
                            <div class="prix"><?= number_format($materiel->getPrixJour(), 0, ',', ' ') ?> DT <span>/ jour</span></div>
                            <?php if (!$materiel->estDisponible()): ?>
                                <span class="badge bg-warning text-dark">En maintenance</span>
                            <?php elseif ($estAgriculteur): ?>
                                <a href="index.php?action=reservation_form&materiel=<?= $materiel->getId() ?>" class="btn btn-eco btn-sm">Réserver</a>
                            <?php else: ?>
                                <span class="badge bg-success">Disponible</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (empty($materiels)): ?>
                <div class="col-12 text-muted">Aucun matériel dans cette catégorie.</div>
            <?php endif; ?>
        </div>

        <?php if ($estAgriculteur): ?>
            <section id="mes-reservations" class="card card-agri p-4">
                <h2 class="h4 fw-bold text-foret mb-3">Mes réservations</h2>
                <?php if (empty($mesReservations)): ?>
                    <p class="text-muted mb-0">Vous n'avez aucune réservation pour le moment.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead><tr><th>Matériel</th><th>Période</th><th>Total</th><th>Statut</th><th class="text-end">Actions</th></tr></thead>
                            <tbody>
                                <?php foreach ($mesReservations as $reservation): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= $e($reservation->getMaterielNom()) ?></td>
                                        <td class="small"><?= date('d/m/Y', strtotime($reservation->getDateDebut())) ?> → <?= date('d/m/Y', strtotime($reservation->getDateFin())) ?> (<?= $reservation->getNbJours() ?> j)</td>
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
                                            <?php if ($reservation->estModifiable()): ?>
                                                <a href="index.php?action=reservation_form&id=<?= $reservation->getId() ?>" class="btn btn-sm btn-outline-success">Modifier</a>
                                                <form method="POST" action="index.php?action=reservation_annuler" class="d-inline" onsubmit="return confirm('Annuler cette réservation ?')">
                                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                                    <input type="hidden" name="id" value="<?= $reservation->getId() ?>">
                                                    <button class="btn btn-sm btn-outline-danger">Annuler</button>
                                                </form>
                                            <?php elseif ($reservation->getStatut() === 'confirmee'): ?>
                                                <a href="index.php?action=reservation_facture&id=<?= $reservation->getId() ?>" target="_blank" rel="noopener" class="btn btn-sm btn-success"><i class="bi bi-receipt me-1"></i>Facture</a>
                                            <?php else: ?>
                                                <span class="small text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        <?php elseif (!isset($_SESSION['user_id'])): ?>
            <div class="cta-agri">
                <div><h2 class="h4 fw-bold mb-1">Besoin d'un tracteur ou d'un kit d'irrigation ?</h2><p class="mb-0 opacity-75">Connectez-vous avec un compte agriculteur pour réserver du matériel.</p></div>
                <a href="index.php?action=login" class="btn btn-ocre">Se connecter</a>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php
require __DIR__ . '/../includes/footer.php';
require __DIR__ . '/../includes/scripts.php';
?>