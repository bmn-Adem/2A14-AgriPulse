<?php
/**
 * views/front/recoltes.php — Module 1 (Adem) — Front-Office
 * Variables : $saisons, $recoltesPubliques, $saisonFiltre, $estAgriculteur, $mesRecoltes, $mesStats, $saisonsOuvertes, $csrfToken
 */
$pageTitle = 'Récoltes & Rendements — AgriPulse';
require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/spinner.php';
require __DIR__ . '/../includes/navbar.php';

$flashErrors = $_SESSION['flash_errors'] ?? [];
$oldInput = $_SESSION['old_input'] ?? [];
$openModal = $_SESSION['open_modal'] ?? '';
unset($_SESSION['flash_errors'], $_SESSION['old_input'], $_SESSION['open_modal']);

$e = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$val = static function (string $modalKey, string $champ, $defaut) use ($openModal, $oldInput): string {
    $v = ($openModal === $modalKey && array_key_exists($champ, $oldInput)) ? $oldInput[$champ] : $defaut;
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
};
$badgeStatut = ['planifiee' => 'bg-secondary', 'en_cours' => 'bg-success', 'cloturee' => 'bg-dark'];
$badgeQualite = ['premium' => 'bg-warning text-dark', 'standard' => 'bg-success', 'declassee' => 'bg-secondary'];
?>
<main class="flex-grow-1">
    <!-- Bandeau -->
    <section class="page-banner" style="background-image: url('public/assets/images/recoltes.jpg');">
        <div class="container">
            <div class="section-kicker text-warning mb-2">Pôle 01</div>
            <h1 class="fw-bold mb-2">Récoltes & Rendements</h1>
            <p class="mb-0 opacity-75">Suivez les campagnes agricoles, les quantités récoltées et les rendements de chaque parcelle.</p>
        </div>
    </section>

    <div class="container py-5">
        <?php if (!empty($_SESSION['flash_success'])): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm">
                <i class="bi bi-check-circle-fill me-2"></i><?= $e($_SESSION['flash_success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['flash_success']); ?>
        <?php endif; ?>
        <?php if (!empty($flashErrors)): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm">
                <strong><i class="bi bi-exclamation-triangle-fill me-1"></i>Enregistrement refusé :</strong>
                <ul class="mb-0 ps-3 small mt-1"><?php foreach ($flashErrors as $err): ?><li><?= $e($err) ?></li><?php endforeach; ?></ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- ===================== SAISONS ===================== -->
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <div class="section-kicker mb-1">Campagnes agricoles</div>
                <h2 class="section-title h3 mb-0">Saisons en cours et passées</h2>
            </div>
        </div>
        <div class="row g-4 mb-5">
            <?php foreach ($saisons as $s): $taux = $s->getTauxRealisation(); ?>
                <div class="col-md-6 col-lg-4">
                    <a href="index.php?action=recoltes&saison=<?= $s->getId() ?>#liste" class="saison-card <?= $saisonFiltre === $s->getId() ? 'active' : '' ?>">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge <?= $badgeStatut[$s->getStatut()] ?>"><?= $e($s->getStatutLibelle()) ?></span>
                            <span class="small text-muted"><i class="bi bi-flower2 me-1"></i><?= $e($s->getCulture()) ?></span>
                        </div>
                        <h3 class="h6 fw-bold mb-1"><?= $e($s->getNom()) ?></h3>
                        <div class="small text-muted mb-3"><?= date('d/m/Y', strtotime($s->getDateDebut())) ?> → <?= date('d/m/Y', strtotime($s->getDateFin())) ?></div>
                        <div class="d-flex justify-content-between small mb-1">
                            <span><strong><?= number_format($s->getTotalTonnes(), 1, ',', ' ') ?> t</strong> / <?= number_format($s->getObjectifTonnes(), 0, ',', ' ') ?> t</span>
                            <span class="fw-semibold"><?= $taux ?> %</span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar <?= $taux >= 100 ? 'bg-success' : 'bg-warning' ?>" style="width: <?= min(100, $taux) ?>%"></div>
                        </div>
                        <?php if ($s->estObjectifAtteint()): ?>
                            <div class="small fw-semibold text-success mt-2"><i class="bi bi-trophy-fill me-1"></i>Objectif atteint</div>
                        <?php endif; ?>
                        <?php $jours = $s->getJoursRestants(); if ($jours !== null): ?>
                            <div class="small fw-semibold <?= $jours <= 15 ? 'text-danger' : 'text-success' ?> mt-2"><i class="bi bi-hourglass-split me-1"></i><?= $jours === 0 ? 'Dernier jour de la saison' : 'Encore ' . $jours . ' jour(s) pour récolter' ?></div>
                        <?php endif; ?>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- ===================== MES RÉCOLTES (agriculteur) ===================== -->
        <section id="mes-recoltes" class="mb-5">
        <?php if ($estAgriculteur): ?>
            <div class="card card-agri p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                    <div>
                        <div class="section-kicker mb-1">Espace agriculteur</div>
                        <h2 class="h4 fw-bold text-foret mb-0">Mes récoltes</h2>
                    </div>
                    <button class="btn btn-eco" data-bs-toggle="modal" data-bs-target="#modal-recolte_create-0" <?= empty($saisonsOuvertes) ? 'disabled' : '' ?>>
                        <i class="bi bi-plus-lg me-1"></i>Déclarer une récolte
                    </button>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-6 col-lg-3"><div class="mini-stat"><span>Récoltes</span><strong><?= $mesStats['nb_recoltes'] ?></strong></div></div>
                    <div class="col-6 col-lg-3"><div class="mini-stat"><span>Production</span><strong><?= number_format($mesStats['total_tonnes'], 1, ',', ' ') ?> t</strong></div></div>
                    <div class="col-6 col-lg-3"><div class="mini-stat"><span>Rendement moyen</span><strong><?= number_format($mesStats['rendement_moyen'], 2, ',', ' ') ?> t/ha</strong></div></div>
                    <div class="col-6 col-lg-3"><div class="mini-stat"><span>Lots premium</span><strong><?= $mesStats['nb_premium'] ?></strong></div></div>
                </div>

                <?php if (empty($mesRecoltes)): ?>
                    <p class="text-muted mb-0">Vous n'avez encore déclaré aucune récolte.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead><tr><th>Produit</th><th>Saison</th><th>Date</th><th class="text-end">Quantité</th><th class="text-end">Rendement</th><th>Qualité</th><th class="text-end">Actions</th></tr></thead>
                            <tbody>
                            <?php foreach ($mesRecoltes as $r): ?>
                                <tr>
                                    <td><div class="fw-semibold"><?= $e($r->getProduit()) ?></div><div class="small text-muted"><?= $e($r->getParcelle()) ?> · <?= number_format($r->getSuperficieHa(), 2, ',', ' ') ?> ha</div></td>
                                    <td class="small"><?= $e($r->getSaisonNom()) ?></td>
                                    <td class="small"><?= date('d/m/Y', strtotime($r->getDateRecolte())) ?></td>
                                    <td class="text-end fw-semibold"><?= number_format($r->getQuantiteKg(), 0, ',', ' ') ?> kg</td>
                                    <td class="text-end"><?= number_format($r->getRendement(), 2, ',', ' ') ?> t/ha</td>
                                    <td><span class="badge <?= $badgeQualite[$r->getQualite()] ?>"><?= $e($r->getQualiteLibelle()) ?></span></td>
                                    <td class="text-end text-nowrap">
                                        <?php if ($r->estModifiable()): ?>
                                            <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#modal-recolte_update-<?= $r->getId() ?>"><i class="bi bi-pencil"></i></button>
                                            <form method="POST" action="index.php?action=recolte_delete" class="d-inline" onsubmit="return confirm('Supprimer cette récolte ?');">
                                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                                <input type="hidden" name="id" value="<?= $r->getId() ?>">
                                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                            </form>
                                        <?php else: ?>
                                            <span class="small text-muted"><i class="bi bi-lock-fill me-1"></i>Saison clôturée</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php elseif (!isset($_SESSION['user_id'])): ?>
            <div class="cta-agri">
                <div>
                    <h2 class="h4 fw-bold mb-1">Vous êtes agriculteur ?</h2>
                    <p class="mb-0 opacity-75">Créez votre compte vérifié pour déclarer vos récoltes et suivre vos rendements.</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="index.php?action=register" class="btn btn-ocre">Créer un compte</a>
                    <a href="index.php?action=login" class="btn btn-glass">Se connecter</a>
                </div>
            </div>
        <?php endif; ?>
        </section>

        <!-- ===================== LISTE PUBLIQUE ===================== -->
        <section id="liste">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
                <div>
                    <div class="section-kicker mb-1">Production</div>
                    <h2 class="section-title h3 mb-0">Dernières récoltes déclarées</h2>
                </div>
                <form method="GET" action="index.php#liste" class="d-flex gap-2">
                    <input type="hidden" name="action" value="recoltes">
                    <select name="saison" class="form-select" onchange="this.form.submit()">
                        <option value="0">Toutes les saisons</option>
                        <?php foreach ($saisons as $s): ?>
                            <option value="<?= $s->getId() ?>" <?= $saisonFiltre === $s->getId() ? 'selected' : '' ?>><?= $e($s->getNom()) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
            <div class="row g-3">
                <?php if (empty($recoltesPubliques)): ?>
                    <div class="col-12"><div class="card card-agri p-4 text-center text-muted">Aucune récolte pour cette saison.</div></div>
                <?php endif; ?>
                <?php foreach ($recoltesPubliques as $r): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="recolte-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="fw-bold"><?= $e($r->getProduit()) ?></div>
                                    <div class="small text-muted"><?= $e($r->getSaisonNom()) ?></div>
                                </div>
                                <span class="badge <?= $badgeQualite[$r->getQualite()] ?>"><?= $e($r->getQualiteLibelle()) ?></span>
                            </div>
                            <div class="d-flex gap-3 mt-3">
                                <div><div class="small text-muted">Quantité</div><div class="fw-bold"><?= number_format($r->getQuantiteKg() / 1000, 2, ',', ' ') ?> t</div></div>
                                <div><div class="small text-muted">Rendement</div><div class="fw-bold text-eco"><?= number_format($r->getRendement(), 2, ',', ' ') ?> t/ha</div></div>
                                <div><div class="small text-muted">Date</div><div class="fw-bold"><?= date('d/m/Y', strtotime($r->getDateRecolte())) ?></div></div>
                            </div>
                            <div class="small text-muted mt-3"><i class="bi bi-person me-1"></i><?= $e($r->getAgriculteurNom()) ?> · <?= $e($r->getParcelle()) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
</main>

<?php
if ($estAgriculteur) {
    $formsRecolte = [['key' => 'recolte_create-0', 'action' => 'recolte_create', 'titre' => 'Déclarer une récolte', 'recolte' => null]];
    foreach ($mesRecoltes as $r) {
        if ($r->estModifiable()) {
            $formsRecolte[] = ['key' => 'recolte_update-' . $r->getId(), 'action' => 'recolte_update', 'titre' => 'Modifier ma récolte', 'recolte' => $r];
        }
    }
    $formRecolteContext = 'front';
    foreach ($formsRecolte as $f) {
        require __DIR__ . '/../recoltes/form_recolte_modal.php';
    }
}
?>
<script>window.AP_OPEN_MODAL = <?= json_encode($openModal) ?>;</script>
<script src="public/assets/js/recoltes.js"></script>
<?php
require __DIR__ . '/../includes/footer.php';
require __DIR__ . '/../includes/scripts.php';
?>
