<?php
$pageTitle = 'Cultures & Plantations — AgriPulse';
require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/spinner.php';
require __DIR__ . '/../includes/navbar.php';

$h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$couleurStatut = ['semee' => 'secondary', 'en_croissance' => 'success', 'prete' => 'warning', 'recoltee' => 'primary', 'echec' => 'danger'];
$iconeFamille = ['cereale' => 'bi-flower3', 'legume' => 'bi-basket2', 'arboriculture' => 'bi-tree', 'legumineuse' => 'bi-flower1', 'fourrage' => 'bi-flower2'];
$moisCourant = (int) date('n');
?>
<link rel="stylesheet" href="public/assets/css/plantations.css">
<main class="flex-grow-1">
    <section class="page-banner" style="background-image: url('public/assets/images/plantations.jpg');">
        <div class="container">
            <div class="section-kicker text-warning mb-2">Pôle 02</div>
            <h1 class="fw-bold mb-2">Cultures & Plantations</h1>
            <p class="mb-0 opacity-75">Le bon semis au bon moment : calendrier des variétés et suivi du cycle de vos cultures.</p>
        </div>
    </section>

    <div class="container py-5">
        <?php foreach (['flash_success' => 'success', 'flash_error' => 'danger'] as $cle => $type): if (!empty($_SESSION[$cle])): ?>
            <div class="alert alert-<?= $type ?> alert-dismissible fade show"><?= $h($_SESSION[$cle]) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php unset($_SESSION[$cle]); endif; endforeach; ?>

        <?php if ($estAgriculteur): ?>
        <section id="mes-cultures" class="mb-5">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
                <div>
                    <div class="section-kicker mb-1">Espace agriculteur</div>
                    <h2 class="section-title h3 mb-0">Mon calendrier de cultures</h2>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <?php if ($mesPlantations): ?>
                        <a href="index.php?action=plantations_ics" class="btn btn-outline-success"><i class="bi bi-calendar-plus me-1"></i>Ajouter à mon agenda (.ics)</a>
                    <?php endif; ?>
                    <a href="index.php?action=plantation_form" class="btn btn-eco"><i class="bi bi-plus-lg me-1"></i>Nouvelle plantation</a>
                </div>
            </div>
            <div class="pipeline mb-4">
                <?php foreach (PlantationModel::STATUTS as $cle => $libelle): ?>
                    <div class="pipeline-step"><span class="pipeline-dot bg-<?= $couleurStatut[$cle] ?>"></span><span class="pipeline-label"><?= $libelle ?></span><strong><?= $mesCompteurs[$cle]['nb'] ?></strong></div>
                <?php endforeach; ?>
            </div>

            <?php if (!$mesPlantations): ?>
                <div class="card card-agri p-4 text-muted">Aucune plantation pour le moment. Commencez par une variété dont la période de semis est ouverte ce mois-ci.</div>
            <?php endif; ?>
            <div class="row g-3">
                <?php foreach ($mesPlantations as $p): $av = $p->getAvancement(); $jr = $p->getJoursRestants(); ?>
                    <div class="col-md-6 col-xl-4">
                        <div class="culture-card statut-<?= $p->getStatut() ?>">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <div class="fw-bold"><?= $h($p->getVarieteNom()) ?></div>
                                    <div class="small text-muted"><i class="bi bi-geo me-1"></i><?= $h($p->getParcelle()) ?> · <?= number_format($p->getSuperficieHa(), 2, ',', ' ') ?> ha</div>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-<?= $couleurStatut[$p->getStatut()] ?>"><?= $h($p->getStatutLibelle()) ?></span>
                                    <?php if ($p->estEnRetard()): ?>
                                        <div><span class="badge bg-danger mt-1"><i class="bi bi-exclamation-triangle me-1"></i>En retard de <?= $p->getJoursRetard() ?> j</span></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="cycle">
                                <div class="cycle-bar"><span style="width: <?= $av ?>%"></span></div>
                                <div class="d-flex justify-content-between small text-muted mt-1">
                                    <span><i class="bi bi-flower1"></i> <?= date('d/m/Y', strtotime($p->getDateSemis())) ?></span>
                                    <span><i class="bi bi-basket"></i> <?= date('d/m/Y', strtotime($p->getDateRecoltePrevue())) ?></span>
                                </div>
                            </div>
                            <div class="small mt-2">
                                <?php if ($p->estActive()): ?>
                                    <?= $jr > 0 ? "Récolte dans <strong>{$jr} jours</strong>" : '<strong class="text-warning">Récolte à planifier</strong>' ?> · <?= $av ?> % du cycle
                                <?php else: ?>
                                    <span class="text-muted">Cycle terminé</span>
                                <?php endif; ?>
                                <?php if ($p->getModeCulture() === 'bio'): ?><span class="badge bg-success-subtle text-success ms-1">Bio</span><?php endif; ?>
                            </div>
                            <div class="d-flex gap-2 mt-3">
                                <a href="index.php?action=plantation_form&id=<?= $p->getId() ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-pencil me-1"></i>Mettre à jour</a>
                                <?php if ($p->getStatut() !== 'recoltee'): ?>
                                    <form method="POST" action="index.php?action=plantation_delete" class="ms-auto" onsubmit="return confirm('Supprimer cette plantation ?')">
                                        <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>"><input type="hidden" name="id" value="<?= $p->getId() ?>">
                                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <section>
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
                <div>
                    <div class="section-kicker mb-1">Catalogue</div>
                    <h2 class="section-title h3 mb-0">Que semer en <?= mb_strtolower(VarieteCultureModel::MOIS[$moisCourant]) ?> ?</h2>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="index.php?action=plantations" class="chip <?= $familleFiltre === '' ? 'active' : '' ?>">Toutes</a>
                    <?php foreach (VarieteCultureModel::FAMILLES as $k => $lib): ?>
                        <a href="index.php?action=plantations&famille=<?= $k ?>" class="chip <?= $familleFiltre === $k ? 'active' : '' ?>"><?= $lib ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="row g-3">
                <?php foreach ($varietes as $v): $ouvert = $v->accepteSemisEnMois($moisCourant); ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="variete-card h-100 <?= $ouvert ? 'ouverte' : '' ?>">
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <span class="variete-icone"><i class="bi <?= $iconeFamille[$v->getFamille()] ?? 'bi-flower1' ?>"></i></span>
                                <div>
                                    <div class="fw-bold"><?= $h($v->getNom()) ?></div>
                                    <div class="small text-muted"><?= $h($v->getFamilleLibelle()) ?> · <?= $v->getDureeCycleJours() ?> jours · eau <?= mb_strtolower($h($v->getBesoinEauLibelle())) ?></div>
                                </div>
                            </div>
                            <div class="calendrier my-2">
                                <?php for ($m = 1; $m <= 12; $m++): ?>
                                    <span class="<?= $v->accepteSemisEnMois($m) ? 'on' : '' ?> <?= $m === $moisCourant ? 'now' : '' ?>" title="<?= VarieteCultureModel::MOIS[$m] ?>"><?= mb_substr(VarieteCultureModel::MOIS[$m], 0, 1) ?></span>
                                <?php endfor; ?>
                            </div>
                            <?php if ($ouvert): ?>
                                <div class="small text-success fw-semibold"><i class="bi bi-check-circle me-1"></i>Période de semis ouverte</div>
                            <?php else: ?>
                                <div class="small text-muted">Semis : <?= $h(mb_strtolower($v->getPeriodeSemis())) ?></div>
                            <?php endif; ?>
                            <?php if ($v->getDescription()): ?><p class="small text-muted mb-0 mt-2"><?= $h($v->getDescription()) ?></p><?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (!$estAgriculteur && !isset($_SESSION['user_id'])): ?>
                <div class="cta-agri mt-5">
                    <div><h2 class="h4 fw-bold mb-1">Planifiez vos semis avec AgriPulse</h2><p class="mb-0 opacity-75">Créez un compte agriculteur pour suivre le cycle de chacune de vos cultures.</p></div>
                    <a href="index.php?action=register" class="btn btn-ocre">Créer un compte</a>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>
<?php
require __DIR__ . '/../includes/footer.php';
require __DIR__ . '/../includes/scripts.php';
?>