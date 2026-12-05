<?php
$pageTitle = 'AgriPulse — Transition Écologique & Agriculture Durable';
$navOverlay = true;
require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/spinner.php';
require __DIR__ . '/../includes/navbar.php';

$modules = [
    ['num' => '01', 'img' => 'recoltes.jpg',    'titre' => 'Récoltes & Rendements',    'texte' => 'Suivi des quantités récoltées, de la qualité et des rendements par saison agricole.'],
    ['num' => '02', 'img' => 'plantations.jpg', 'titre' => 'Cultures & Plantations',   'texte' => 'Du semis à la maturation : variétés, calendrier et cycle de vie de chaque parcelle.'],
    ['num' => '03', 'img' => 'equipements.jpg', 'titre' => 'Équipements partagés',     'texte' => 'Économie circulaire : réservez et louez le matériel agricole entre exploitants.'],
    ['num' => '04', 'img' => 'ateliers.jpg',    'titre' => 'Ateliers écologiques',     'texte' => 'Formations pratiques : compostage, agroécologie, gestion raisonnée de l\'eau.'],
    ['num' => '05', 'img' => 'diagnostic.jpg',  'titre' => 'Diagnostic des sols',      'texte' => 'Analyses pH, humidité et NPK avec des recommandations agronomiques ciblées.'],
];
?>
<main class="flex-grow-1">

    <!-- ===================== HERO ===================== -->
    <section class="hero">
        <div class="container">
            <?php if (!empty($_SESSION['flash_success'])): ?>
                <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <?= htmlspecialchars($_SESSION['flash_success'], ENT_QUOTES, 'UTF-8') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>

            <div class="row align-items-center g-5">
                <div class="col-lg-7">
                    <span class="hero-badge"><i class="bi bi-geo-alt-fill me-1"></i>24 gouvernorats · Tunisie</span>
                    <h1 class="mt-4 mb-3">Le pouls de la terre,<br>au service d'une <span class="accent">agriculture durable</span>.</h1>
                    <p class="lead mb-4">
                        AgriPulse réunit agriculteurs, consommateurs et professionnels autour d'une même plateforme :
                        récoltes, cultures, matériel partagé, ateliers et diagnostic des sols.
                    </p>

                    <?php if (!isset($_SESSION['user_id'])): ?>
                        <div class="d-flex flex-wrap gap-3 mb-5">
                            <a href="index.php?action=register" class="btn btn-ocre btn-lg">
                                <i class="bi bi-person-plus-fill me-2"></i>Rejoindre AgriPulse
                            </a>
                            <a href="index.php?action=login" class="btn btn-glass btn-lg">
                                <i class="bi bi-box-arrow-in-right me-2"></i>Se connecter
                            </a>
                            <button type="button" class="btn btn-video-hero btn-lg" data-bs-toggle="modal" data-bs-target="#modalVideo">
                                <span class="play-mini"><i class="bi bi-play-fill"></i></span>Voir la vidéo
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="hero-card d-inline-flex align-items-center gap-3 mb-5">
                            <i class="bi bi-person-check-fill fs-3 text-success"></i>
                            <div>
                                Bienvenue <strong><?= htmlspecialchars(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong><br>
                                <span class="small opacity-75">Espace <?= htmlspecialchars($_SESSION['role_libelle'] ?? $_SESSION['role'], ENT_QUOTES, 'UTF-8') ?> actif</span>
                            </div>
                        </div>
                        <div class="mb-5">
                            <button type="button" class="btn btn-video-hero btn-lg" data-bs-toggle="modal" data-bs-target="#modalVideo">
                                <span class="play-mini"><i class="bi bi-play-fill"></i></span>Voir la vidéo
                            </button>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex flex-wrap gap-4">
                        <div class="hero-stat"><strong>5</strong><span>pôles métiers</span></div>
                        <div class="hero-stat"><strong>3</strong><span>profils vérifiés</span></div>
                        <div class="hero-stat"><strong>24</strong><span>gouvernorats couverts</span></div>
                    </div>
                </div>

                <div class="col-lg-5 d-none d-lg-block">
                    <div class="hero-card">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold"><i class="bi bi-activity me-2 text-success"></i>Parcelle — Oliveraie Sfax</span>
                            <span class="badge bg-success">En direct</span>
                        </div>
                        <div class="metric"><i class="bi bi-droplet-half" style="background:rgba(14,165,233,.25);color:#7dd3fc"></i><div><div class="small opacity-75">Humidité du sol</div><strong>32 %</strong></div></div>
                        <div class="metric"><i class="bi bi-thermometer-sun" style="background:rgba(202,138,4,.3);color:#fcd34d"></i><div><div class="small opacity-75">pH mesuré</div><strong>7,2 — Neutre</strong></div></div>
                        <div class="metric"><i class="bi bi-basket2" style="background:rgba(74,222,128,.25);color:#86efac"></i><div><div class="small opacity-75">Rendement estimé</div><strong>4,8 t / ha</strong></div></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tracé "pulse" animé (rappel du logo) -->
        <svg class="hero-pulse" viewBox="0 0 1600 120" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 70 H900 L940 70 L965 20 L990 110 L1015 40 L1035 70 H1600" fill="none" stroke="#4ADE80" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <svg class="hero-wave" viewBox="0 0 1440 80" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0,48 C240,90 480,0 720,30 C960,60 1200,80 1440,40 L1440,80 L0,80 Z" fill="#F7F5EE"/>
        </svg>
    </section>

    <section class="section section-video" id="video">
        <div class="container">
            <div class="row g-5 align-items-center">
                <div class="col-lg-5 reveal">
                    <div class="section-kicker mb-2">AgriPulse en action</div>
                    <h2 class="section-title mb-3">Une journée avec Ahmed, agriculteur tunisien</h2>
                    <p class="text-muted mb-4">
                        Du diagnostic de son sol jusqu'à la récolte, Ahmed pilote toute sa ferme depuis son téléphone,
                        dans ses champs comme chez lui.
                    </p>
                    <ul class="video-etapes mb-4">
                        <li><i class="bi bi-moisture"></i>Il analyse son sol et reçoit des conseils</li>
                        <li><i class="bi bi-flower1"></i>Il planifie ses semis selon la saison</li>
                        <li><i class="bi bi-truck"></i>Il réserve un tracteur en quelques clics</li>
                        <li><i class="bi bi-basket2"></i>Il connaît le rendement réel de sa récolte</li>
                        <li><i class="bi bi-people"></i>Il partage son savoir en atelier</li>
                    </ul>
                    <button type="button" class="btn btn-eco btn-lg" data-bs-toggle="modal" data-bs-target="#modalVideo">
                        <i class="bi bi-play-circle-fill me-2"></i>Regarder avec le son
                    </button>
                </div>
                <div class="col-lg-7 reveal">
                    <button type="button" class="video-apercu" data-bs-toggle="modal" data-bs-target="#modalVideo" aria-label="Ouvrir la vidéo de présentation d'AgriPulse">
                        <img src="public/assets/video/agripulse-poster.jpg" alt="Ahmed pèse sa récolte de blé dans son champ" loading="lazy" width="1280" height="720">
                        <span class="video-voile"></span>
                        <span class="video-play"><i class="bi bi-play-fill"></i></span>
                        <span class="video-badge"><i class="bi bi-volume-up-fill me-1"></i>1 min · avec le son</span>
                    </button>
                </div>
            </div>
        </div>
    </section>

    <!-- ===================== MODULES ===================== -->
    <section class="section" id="modules">
        <div class="container">
            <div class="row align-items-end mb-5 g-3 reveal">
                <div class="col-lg-7">
                    <div class="section-kicker mb-2">Nos 5 pôles</div>
                    <h2 class="section-title mb-0">Tout le cycle agricole, sur une seule plateforme</h2>
                </div>
                <div class="col-lg-5 text-lg-end text-muted">
                    De la préparation du sol jusqu'à la récolte, chaque pôle répond à un besoin concret des exploitants tunisiens.
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-5 reveal">
                    <a href="index.php?action=recoltes" class="module-card tall">
                        <img src="public/assets/images/<?= $modules[0]['img'] ?>" alt="<?= htmlspecialchars($modules[0]['titre'], ENT_QUOTES, 'UTF-8') ?>">
                        <div class="module-body">
                            <div class="module-num">PÔLE <?= $modules[0]['num'] ?></div>
                            <h3><?= htmlspecialchars($modules[0]['titre'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <p><?= htmlspecialchars($modules[0]['texte'], ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </a>
                </div>
                <div class="col-lg-7">
                    <div class="row g-4">
                        <?php $liens = ['02' => 'plantations', '03' => 'materiels', '04' => 'ateliers', '05' => 'diagnostics']; ?>
                        <?php foreach (array_slice($modules, 1) as $m): $lien = $liens[$m['num']] ?? null; ?>
                            <div class="col-md-6 reveal">
                                <<?= $lien ? 'a href="index.php?action=' . $lien . '"' : 'div' ?> class="module-card">
                                    <img src="public/assets/images/<?= $m['img'] ?>" alt="<?= htmlspecialchars($m['titre'], ENT_QUOTES, 'UTF-8') ?>">
                                    <div class="module-body">
                                        <div class="module-num">PÔLE <?= $m['num'] ?></div>
                                        <h3><?= htmlspecialchars($m['titre'], ENT_QUOTES, 'UTF-8') ?></h3>
                                        <p><?= htmlspecialchars($m['texte'], ENT_QUOTES, 'UTF-8') ?></p>
                                    </div>
                                </<?= $lien ? 'a' : 'div' ?>>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ===================== IMPACT ===================== -->
    <section class="impact-band py-5">
        <div class="container py-4">
            <div class="row text-center g-4">
                <div class="col-6 col-lg-3 reveal"><div class="impact-num">-30 %</div><div class="small opacity-75 mt-2">d'eau d'irrigation visée grâce au suivi d'humidité</div></div>
                <div class="col-6 col-lg-3 reveal"><div class="impact-num">0</div><div class="small opacity-75 mt-2">intermédiaire entre producteur et client</div></div>
                <div class="col-6 col-lg-3 reveal"><div class="impact-num">100 %</div><div class="small opacity-75 mt-2">des comptes professionnels vérifiés</div></div>
                <div class="col-6 col-lg-3 reveal"><div class="impact-num">NPK</div><div class="small opacity-75 mt-2">analyse des sols et recommandations ciblées</div></div>
            </div>
        </div>
    </section>

    <!-- ===================== PROFILS ===================== -->
    <section class="section" id="profils">
        <div class="container">
            <div class="row g-5 align-items-center">
                <div class="col-lg-5 reveal">
                    <div class="photo-frame">
                        <img src="public/assets/images/marche.jpg" alt="Produits frais du terroir tunisien">
                        <div class="floating-chip" style="left:-18px; bottom:40px;">
                            <i class="bi bi-patch-check-fill fs-3 text-success"></i>
                            <div><strong>Producteur vérifié</strong><br><span class="text-muted">CIN + attestation UTAP / CRDA</span></div>
                        </div>
                        <div class="floating-chip" style="right:-14px; top:30px;">
                            <i class="bi bi-truck fs-3 text-ocre"></i>
                            <div><strong>Circuit court</strong><br><span class="text-muted">du champ à votre table</span></div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="reveal">
                        <div class="section-kicker mb-2">Trois profils, une communauté</div>
                        <h2 class="section-title mb-4">Choisissez votre espace</h2>
                    </div>
                    <div class="row g-4">
                        <div class="col-md-4 reveal">
                            <div class="profile-card">
                                <div class="icon" style="background:#dcfce7;color:#064E3B"><i class="bi bi-tree-fill"></i></div>
                                <h5 class="fw-bold">Agriculteur</h5>
                                <ul><li>CIN + justificatif</li><li>Gestion des parcelles</li><li>Vente directe</li></ul>
                            </div>
                        </div>
                        <div class="col-md-4 reveal">
                            <div class="profile-card eau">
                                <div class="icon" style="background:#e0f2fe;color:#0369a1"><i class="bi bi-bag-heart-fill"></i></div>
                                <h5 class="fw-bold">Client B2C</h5>
                                <ul><li>Activation immédiate</li><li>Produits du terroir</li><li>Livraison à domicile</li></ul>
                            </div>
                        </div>
                        <div class="col-md-4 reveal">
                            <div class="profile-card ocre">
                                <div class="icon" style="background:#fef3c7;color:#a16207"><i class="bi bi-building-check"></i></div>
                                <h5 class="fw-bold">Client B2B</h5>
                                <ul><li>Matricule fiscal</li><li>Patente / RNE</li><li>Commandes en gros</li></ul>
                            </div>
                        </div>
                    </div>
                    <?php if (!isset($_SESSION['user_id'])): ?>
                        <a href="index.php?action=register" class="btn btn-eco btn-lg mt-4 reveal">
                            Créer mon compte <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</main>

<div class="modal fade modal-video" id="modalVideo" tabindex="-1" aria-labelledby="modalVideoTitre" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title" id="modalVideoTitre"><i class="bi bi-play-circle-fill me-2"></i>AgriPulse — une journée avec Ahmed</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body p-0">
                <div class="ratio ratio-16x9">
                    <video id="videoComplete" controls playsinline preload="none" poster="public/assets/video/agripulse-poster.jpg">
                        <source src="public/assets/video/agripulse-demo.mp4" type="video/mp4">
                        Votre navigateur ne peut pas lire cette vidéo.
                    </video>
                </div>
            </div>
        </div>
    </div>
</div>

<link rel="stylesheet" href="public/assets/css/accueil-video.css">
<script src="public/assets/js/accueil-video.js"></script>
<?php
require __DIR__ . '/../includes/footer.php';
require __DIR__ . '/../includes/scripts.php';
?>
