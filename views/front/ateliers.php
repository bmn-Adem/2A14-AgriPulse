<?php
$pageTitle = 'Ateliers écologiques — AgriPulse';
require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/spinner.php';
require __DIR__ . '/../includes/navbar.php';

$e = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
$mois = ['01' => 'JAN', '02' => 'FÉV', '03' => 'MAR', '04' => 'AVR', '05' => 'MAI', '06' => 'JUIN', '07' => 'JUIL', '08' => 'AOÛT', '09' => 'SEPT', '10' => 'OCT', '11' => 'NOV', '12' => 'DÉC'];
$couleurs = ['proposee' => 'warning text-dark', 'confirmee' => 'success', 'annulee' => 'secondary'];
?>
<link rel="stylesheet" href="public/assets/css/ateliers.css">
<main class="flex-grow-1">
    <section class="page-banner" style="background-image: url('public/assets/images/ateliers.jpg');">
        <div class="container">
            <div class="section-kicker text-warning mb-2">Pôle 04</div>
            <h1 class="fw-bold mb-2">Ateliers écologiques</h1>
            <p class="mb-0 opacity-75">Apprendre entre agriculteurs : compostage, agroécologie, irrigation économe, semences paysannes.</p>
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

        <div class="row g-5">
            <div class="col-lg-7">
                <div class="section-kicker mb-1">Catalogue</div>
                <h2 class="section-title h3 mb-3">Nos ateliers</h2>
                <div class="d-flex flex-wrap gap-2 mb-4">
                    <a href="index.php?action=ateliers" class="chip-theme <?= $themeChoisi === '' ? 'actif' : '' ?>">Tous</a>
                    <?php foreach (AtelierEcoModel::THEMES as $cle => $theme): ?>
                        <a href="index.php?action=ateliers&theme=<?= $cle ?>" class="chip-theme <?= $themeChoisi === $cle ? 'actif' : '' ?>"><i class="bi <?= $theme['icone'] ?> me-1"></i><?= $e($theme['libelle']) ?></a>
                    <?php endforeach; ?>
                </div>
                <div class="row g-3">
                    <?php foreach ($ateliers as $atelier): ?>
                        <div class="col-md-6">
                            <div class="atelier-tuile theme-<?= $atelier->getTheme() ?>">
                                <span class="atelier-pastille mb-2"><i class="bi <?= $atelier->getThemeIcone() ?>"></i></span>
                                <h3 class="h6 fw-bold mb-1"><?= $e($atelier->getTitre()) ?></h3>
                                <p class="small text-muted mb-3"><?= $e($atelier->getDescription()) ?></p>
                                <div class="d-flex justify-content-between align-items-center mt-auto small">
                                    <span class="text-muted"><i class="bi bi-clock me-1"></i><?= $atelier->getDureeHeures() ?> h · <?= $e($atelier->getNiveauLibelle()) ?></span>
                                    <?php if ($estAgriculteur): ?>
                                        <a href="index.php?action=session_form&atelier=<?= $atelier->getId() ?>" class="btn btn-sm btn-eco">Animer</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (!$ateliers): ?>
                        <div class="col-12 text-muted">Aucun atelier pour ce thème.</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="section-kicker mb-1">Agenda</div>
                <h2 class="section-title h3 mb-3">Prochaines sessions</h2>
                <div class="agenda">
                    <?php foreach ($agenda as $session): ?>
                        <div class="agenda-ligne">
                            <div class="agenda-date">
                                <span class="jour"><?= date('d', strtotime($session->getDateSession())) ?></span>
                                <span class="mois"><?= $mois[date('m', strtotime($session->getDateSession()))] ?></span>
                            </div>
                            <div>
                                <div class="fw-semibold"><?= $e($session->getAtelierTitre()) ?> <span class="badge <?= $session->getJoursAvant() !== null && $session->getJoursAvant() <= 7 ? 'bg-warning text-dark' : 'bg-success-subtle text-success' ?> ms-1"><i class="bi bi-hourglass-split me-1"></i><?= $session->getCompteARebours() ?></span></div>
                                <div class="small text-muted"><i class="bi bi-clock me-1"></i><?= $session->getHeureDebut() ?> – <?= $session->getHeureFin() ?> · <i class="bi bi-geo-alt me-1"></i><?= $e($session->getLieu()) ?></div>
                                <div class="small text-muted"><i class="bi bi-person me-1"></i><?= $e($session->getAnimateurNom()) ?> · <?= $session->getPlaces() ?> places</div>
                                <div class="d-flex flex-wrap gap-2 mt-2">
                                    <a href="index.php?action=session_ics&id=<?= $session->getId() ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-calendar-plus me-1"></i>Agenda</a>
                                    <a href="index.php?action=session_billet&id=<?= $session->getId() ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary"><i class="bi bi-qr-code me-1"></i>Billet QR</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (!$agenda): ?>
                        <p class="text-muted mb-0">Aucune session confirmée pour le moment.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($estAgriculteur): ?>
            <section id="mes-sessions" class="card card-agri p-4 mt-5">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="h4 fw-bold text-foret mb-0">Les sessions que j'anime</h2>
                    <a href="index.php?action=session_form" class="btn btn-eco btn-sm"><i class="bi bi-plus-lg me-1"></i>Proposer une session</a>
                </div>
                <?php if (!$mesSessions): ?>
                    <p class="text-muted mb-0">Vous n'animez aucune session pour le moment. Partagez votre savoir-faire !</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead><tr><th>Date</th><th>Atelier</th><th>Horaire</th><th>Lieu</th><th>Places</th><th>Statut</th><th class="text-end">Actions</th></tr></thead>
                            <tbody>
                                <?php foreach ($mesSessions as $session): ?>
                                    <tr>
                                        <td class="text-nowrap"><?= date('d/m/Y', strtotime($session->getDateSession())) ?></td>
                                        <td class="fw-semibold"><?= $e($session->getAtelierTitre()) ?></td>
                                        <td class="text-nowrap"><?= $session->getHeureDebut() ?> – <?= $session->getHeureFin() ?></td>
                                        <td><?= $e($session->getLieu()) ?></td>
                                        <td><?= $session->getPlaces() ?></td>
                                        <td><span class="badge bg-<?= $couleurs[$session->getStatut()] ?>"><?= $e($session->getStatutLibelle()) ?></span></td>
                                        <td class="text-end text-nowrap">
                                            <?php if ($session->estModifiableParAnimateur()): ?>
                                                <a href="index.php?action=session_form&id=<?= $session->getId() ?>" class="btn btn-sm btn-outline-success">Modifier</a>
                                                <form method="POST" action="index.php?action=session_annuler" class="d-inline" onsubmit="return confirm('Annuler cette session ?')">
                                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                                    <input type="hidden" name="id" value="<?= $session->getId() ?>">
                                                    <button class="btn btn-sm btn-outline-danger">Annuler</button>
                                                </form>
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
            <div class="cta-agri mt-5">
                <div><h2 class="h4 fw-bold mb-1">Vous maîtrisez une pratique durable ?</h2><p class="mb-0 opacity-75">Connectez-vous avec un compte agriculteur pour animer une session.</p></div>
                <a href="index.php?action=login" class="btn btn-ocre">Se connecter</a>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php
require __DIR__ . '/../includes/footer.php';
require __DIR__ . '/../includes/scripts.php';
?>
