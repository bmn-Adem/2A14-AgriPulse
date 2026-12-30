<?php
declare(strict_types=1);

// Affichage des erreurs en développement local
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

// 1. Configuration sécurisée de la session
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
session_start();

// 2. Expiration automatique par inactivité (30 minutes)
$sessionLifetime = 1800;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $sessionLifetime) {
    $_SESSION = [];
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();

// 3. En-têtes HTTP de sécurité
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/RecolteController.php';     // Module 1 — Récoltes (Adem)
require_once __DIR__ . '/controllers/PlantationController.php';
require_once __DIR__ . '/controllers/MaterielController.php';
require_once __DIR__ . '/controllers/DiagnosticController.php';
require_once __DIR__ . '/controllers/AtelierController.php';

$authController = new AuthController();
$userController = new UserController();
$recolteController = new RecolteController();
$plantationController = new PlantationController();
$materielController = new MaterielController();
$diagnosticController = new DiagnosticController();
$atelierController = new AtelierController();
$csrfToken = $authController->getCsrfToken();

$action = $_GET['action'] ?? 'home';
$errors = [];

/**
 * Pattern POST/Redirect/GET : en cas d'erreurs de validation, on mémorise les erreurs,
 * les valeurs saisies et le formulaire à rouvrir, puis on redirige.
 */
function redirectAvecErreurs(string $url, array $errors, string $modal): void
{
    $old = $_POST;
    unset($old['csrf_token']);
    $_SESSION['flash_errors'] = $errors;
    $_SESSION['old_input'] = $old;
    $_SESSION['open_modal'] = $modal;
    header('Location: ' . $url);
    exit;
}

switch ($action) {
    case 'home':
        require __DIR__ . '/views/front/home.php';
        break;

    case 'register':
        if (AuthController::isAuthenticated()) {
            header('Location: index.php?action=home');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $authController->register($_POST, $_FILES);
            if (empty($errors)) {
                $profile = $_POST['profile_type'] ?? 'client_b2c';
                $_SESSION['flash_success'] = ($profile === 'client_b2c')
                    ? 'Votre compte Client B2C a été créé et activé avec succès. Vous pouvez vous connecter.'
                    : 'Votre dossier professionnel a été enregistré. Un administrateur AgriPulse validera vos justificatifs sous peu.';
                header('Location: index.php?action=login');
                exit;
            }
        }
        require __DIR__ . '/views/auth/register.php';
        break;

    case 'login':
        if (AuthController::isAuthenticated()) {
            header('Location: index.php?action=home');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $authController->login($_POST);
            if (empty($errors)) {
                $_SESSION['flash_success'] = 'Connexion réussie. Bienvenue sur AgriPulse !';
                if (($_SESSION['role'] ?? '') === 'admin') {
                    header('Location: index.php?action=admin_dashboard');
                } else {
                    header('Location: index.php?action=home');
                }
                exit;
            }
        }
        require __DIR__ . '/views/auth/login.php';
        break;

    case 'logout':
        $authController->logout();
        header('Location: index.php?action=login');
        exit;

    case 'admin_dashboard':
        AuthController::requireRole('admin');
        $pendingUsers = $userController->getPendingUsers();
        $stats = [
            'total'        => $userController->countAllUsers(),
            'pending'      => $userController->countByStatut('en_attente'),
            'agriculteurs' => $userController->countByRole('agriculteur'),
            'b2b'          => $userController->countByRole('client_b2b'),
            'b2c'          => $userController->countByRole('client_b2c'),
        ];
        $pageTitle = 'Tableau de bord';
        $currentPage = 'dashboard';
        $contentView = __DIR__ . '/views/back/dashboard.php';
        require __DIR__ . '/views/layout_admin.php';
        break;

    case 'admin_users':
        AuthController::requireRole('admin');
        $search = trim($_GET['search'] ?? '');
        $roleFilter = trim($_GET['role'] ?? '');
        $statutFilter = trim($_GET['statut'] ?? '');

        $users = $userController->getAllUsers($search, $roleFilter, $statutFilter);
        $pendingUsers = $userController->getPendingUsers();
        $roles = $userController->getAllRoles();
        $stats = [
            'total'        => $userController->countAllUsers(),
            'pending'      => $userController->countByStatut('en_attente'),
            'agriculteurs' => $userController->countByRole('agriculteur'),
            'b2b'          => $userController->countByRole('client_b2b'),
            'b2c'          => $userController->countByRole('client_b2c'),
        ];
        $pageTitle = 'Gestion des Utilisateurs';
        $currentPage = 'users';
        $contentView = __DIR__ . '/views/back/users.php';
        require __DIR__ . '/views/layout_admin.php';
        break;

    case 'admin_create_user':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $userController->createUser($_POST);
            if (empty($errors)) {
                $_SESSION['flash_success'] = 'Nouvel utilisateur ajouté avec succès.';
                header('Location: index.php?action=admin_users');
                exit;
            }
        }
        $users = $userController->getAllUsers();
        $pendingUsers = $userController->getPendingUsers();
        $roles = $userController->getAllRoles();
        $stats = [
            'total'        => $userController->countAllUsers(),
            'pending'      => $userController->countByStatut('en_attente'),
            'agriculteurs' => $userController->countByRole('agriculteur'),
            'b2b'          => $userController->countByRole('client_b2b'),
            'b2c'          => $userController->countByRole('client_b2c'),
        ];
        $pageTitle = 'Gestion des Utilisateurs';
        $currentPage = 'users';
        $contentView = __DIR__ . '/views/back/users.php';
        require __DIR__ . '/views/layout_admin.php';
        break;
        case 'admin_update_user':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $userController->updateUser($_POST, (int) $_SESSION['user_id']);
            if (empty($errors)) {
                $_SESSION['flash_success'] = 'Informations utilisateur mises à jour avec succès.';
                header('Location: index.php?action=admin_users');
                exit;
            }
        }
        $users = $userController->getAllUsers();
        $pendingUsers = $userController->getPendingUsers();
        $roles = $userController->getAllRoles();
        $stats = [
            'total'        => $userController->countAllUsers(),
            'pending'      => $userController->countByStatut('en_attente'),
            'agriculteurs' => $userController->countByRole('agriculteur'),
            'b2b'          => $userController->countByRole('client_b2b'),
            'b2c'          => $userController->countByRole('client_b2c'),
        ];
        $pageTitle = 'Gestion des Utilisateurs';
        $currentPage = 'users';
        $contentView = __DIR__ . '/views/back/users.php';
        require __DIR__ . '/views/layout_admin.php';
        break;

    case 'admin_verify_user':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int) ($_POST['id'] ?? 0);
            $errors = $userController->verifyUser($id, $_POST['csrf_token'] ?? null);
            if (empty($errors)) {
                $_SESSION['flash_success'] = 'Le dossier professionnel a été approuvé et activé.';
            }
        }
        header('Location: index.php?action=admin_users');
        exit;

    case 'admin_delete_user':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int) ($_POST['id'] ?? 0);
            $errors = $userController->deleteUser($id, $_POST['csrf_token'] ?? null, (int) $_SESSION['user_id']);
            if (empty($errors)) {
                $_SESSION['flash_success'] = 'Utilisateur supprimé définitivement.';
            }
        }
        header('Location: index.php?action=admin_users');
        exit;

    /* =================================================================
     *  MODULE 1 — RÉCOLTES & RENDEMENTS (Adem Ben Mimoun)
     *  Entités : SaisonAgricole (1) ──< (N) Recolte
     * ================================================================= */

    // ----- Front-Office -----
    case 'recoltes':
        $saisonFiltre = (int) ($_GET['saison'] ?? 0);
        $saisons = $recolteController->getAllSaisons();
        $recoltesPubliques = $recolteController->getAllRecoltes($saisonFiltre);
        $estAgriculteur = (($_SESSION['role'] ?? '') === 'agriculteur');
        $mesRecoltes = $estAgriculteur ? $recolteController->getAllRecoltes(0, '', '', (int) $_SESSION['user_id']) : [];
        $mesStats = $estAgriculteur ? $recolteController->getStatistiques((int) $_SESSION['user_id']) : [];
        $saisonsOuvertes = $recolteController->getAllSaisons('en_cours');
        require __DIR__ . '/views/front/recoltes.php';
        break;

    case 'recolte_create':
    case 'recolte_update':
    case 'recolte_delete':
        AuthController::requireRole('agriculteur');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=recoltes');
            exit;
        }
        $agriId = (int) $_SESSION['user_id'];
        if ($action === 'recolte_create') {
            $errors = $recolteController->createRecolte($_POST, $agriId);
            $succes = 'Votre récolte a été enregistrée.';
        } elseif ($action === 'recolte_update') {
            $errors = $recolteController->updateRecolte($_POST, $agriId);
            $succes = 'Votre récolte a été mise à jour.';
        } else {
            $errors = $recolteController->deleteRecolte((int) ($_POST['id'] ?? 0), $_POST['csrf_token'] ?? null, $agriId);
            $succes = 'Récolte supprimée.';
        }
        if (!empty($errors)) {
            redirectAvecErreurs('index.php?action=recoltes#mes-recoltes', $errors, $action . ':' . (int) ($_POST['id'] ?? 0));
        }
        $_SESSION['flash_success'] = $succes;
        header('Location: index.php?action=recoltes#mes-recoltes');
        exit;
        // ----- Back-Office -----
    case 'admin_recoltes':
        AuthController::requireRole('admin');
        $onglet = in_array($_GET['onglet'] ?? '', ['saisons', 'stats'], true) ? $_GET['onglet'] : 'recoltes';
        $filtreSaison = (int) ($_GET['saison'] ?? 0);
        $filtreQualite = trim($_GET['qualite'] ?? '');
        $recherche = trim($_GET['search'] ?? '');
        $saisons = $recolteController->getAllSaisons();
        $recoltes = $recolteController->getAllRecoltes($filtreSaison, $filtreQualite, $recherche);
        $agriculteurs = $recolteController->getAgriculteurs();
        $statsRecoltes = $recolteController->getStatistiques();
        if ($onglet === 'stats') {
            $graphiques = [
                'saisons'  => $recolteController->getProductionParSaison(),
                'qualites' => $recolteController->getRepartitionQualite(),
                'produits' => $recolteController->getRendementParProduit(),
                'mensuel'  => $recolteController->getProductionMensuelle(),
            ];
        }
        $pageTitle = 'Récoltes & Rendements';
        $currentPage = 'recoltes';
        $contentView = __DIR__ . '/views/back/recoltes.php';
        require __DIR__ . '/views/layout_admin.php';
        break;

    case 'admin_recoltes_export':
        AuthController::requireRole('admin');
        $recolteController->exporterCsv((int) ($_GET['saison'] ?? 0), trim($_GET['qualite'] ?? ''), trim($_GET['search'] ?? ''));
        exit;

    case 'admin_saison_create':
    case 'admin_saison_update':
    case 'admin_saison_delete':
    case 'admin_recolte_create':
    case 'admin_recolte_update':
    case 'admin_recolte_delete':
        AuthController::requireRole('admin');
        $estSaison = str_starts_with($action, 'admin_saison');
        $retour = 'index.php?action=admin_recoltes' . ($estSaison ? '&onglet=saisons' : '');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . $retour);
            exit;
        }
        $messages = [
            'admin_saison_create'  => 'Saison agricole ajoutée.',
            'admin_saison_update'  => 'Saison agricole mise à jour.',
            'admin_saison_delete'  => 'Saison agricole supprimée.',
            'admin_recolte_create' => 'Récolte ajoutée.',
            'admin_recolte_update' => 'Récolte mise à jour.',
            'admin_recolte_delete' => 'Récolte supprimée.',
        ];
        $errors = match ($action) {
            'admin_saison_create'  => $recolteController->createSaison($_POST),
            'admin_saison_update'  => $recolteController->updateSaison($_POST),
            'admin_saison_delete'  => $recolteController->deleteSaison((int) ($_POST['id'] ?? 0), $_POST['csrf_token'] ?? null),
            'admin_recolte_create' => $recolteController->createRecolte($_POST),
            'admin_recolte_update' => $recolteController->updateRecolte($_POST),
            'admin_recolte_delete' => $recolteController->deleteRecolte((int) ($_POST['id'] ?? 0), $_POST['csrf_token'] ?? null),
        };
        if (!empty($errors)) {
            redirectAvecErreurs($retour, $errors, $action . ':' . (int) ($_POST['id'] ?? 0));
        }
        $_SESSION['flash_success'] = $messages[$action];
        header('Location: ' . $retour);
        exit;

    /* ============ FIN MODULE 1 — RÉCOLTES ============ */

    case 'plantations':
        $familleFiltre = $_GET['famille'] ?? '';
        $varietes = $plantationController->listerVarietes($familleFiltre);
        $estAgriculteur = (($_SESSION['role'] ?? '') === 'agriculteur');
        $mesPlantations = $estAgriculteur ? $plantationController->listerPlantations(['agriculteur' => (int) $_SESSION['user_id']]) : [];
        $mesCompteurs = $estAgriculteur ? $plantationController->compterParStatut((int) $_SESSION['user_id']) : [];
        require __DIR__ . '/views/front/plantations.php';
        break;

    case 'plantations_ics':
        AuthController::requireRole('agriculteur');
        header('Content-Type: text/calendar; charset=UTF-8');
        header('Content-Disposition: attachment; filename="agripulse-recoltes.ics"');
        echo $plantationController->genererCalendrierIcs((int) $_SESSION['user_id']);
        exit;

    case 'plantation_form':
        AuthController::requireRole('agriculteur');
        $agriId = (int) $_SESSION['user_id'];
        $plantation = isset($_GET['id']) ? $plantationController->trouverPlantation((int) $_GET['id']) : null;
        if ($plantation !== null && $plantation->getAgriculteurId() !== $agriId) {
            http_response_code(403);
            die('<h1>403 — Cette plantation ne vous appartient pas.</h1><a href="index.php?action=plantations">Retour</a>');
        }
        $erreurs = [];
        $saisie = $_POST;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $erreurs = $plantation === null
                ? $plantationController->ajouterPlantation($_POST, $agriId)
                : $plantationController->modifierPlantation(array_merge($_POST, ['id' => $plantation->getId()]), $agriId);
            if (empty($erreurs)) {
                $_SESSION['flash_success'] = $plantation === null ? 'Plantation enregistrée dans votre calendrier.' : 'Plantation mise à jour.';
                header('Location: index.php?action=plantations#mes-cultures');
                exit;
            }
        }
        $varietes = $plantationController->listerVarietes();
        require __DIR__ . '/views/front/plantation_form.php';
        break;

    case 'plantation_delete':
        AuthController::requireRole('agriculteur');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $erreurs = $plantationController->supprimerPlantation((int) ($_POST['id'] ?? 0), $_POST['csrf_token'] ?? null, (int) $_SESSION['user_id']);
            $_SESSION[empty($erreurs) ? 'flash_success' : 'flash_error'] = empty($erreurs) ? 'Plantation supprimée.' : $erreurs['_global'];
        }
        header('Location: index.php?action=plantations#mes-cultures');
        exit;
    case 'admin_plantations':
        AuthController::requireRole('admin');
        $filtres = [
            'statut'   => $_GET['statut'] ?? '',
            'variete'  => (int) ($_GET['variete'] ?? 0),
            'parcelle' => trim($_GET['parcelle'] ?? ''),
        ];
        $plantations = $plantationController->listerPlantations($filtres);
        $compteurs = $plantationController->compterParStatut();
        $varietes = $plantationController->listerVarietes();
        $graphiques = [
            'familles' => $plantationController->superficieParFamille(),
            'mois'     => $plantationController->recoltesPrevuesParMois(),
            'libelles' => VarieteCultureModel::FAMILLES,
        ];
        $pageTitle = 'Cultures & Plantations';
        $currentPage = 'plantations';
        $contentView = __DIR__ . '/views/back/plantations.php';
        require __DIR__ . '/views/layout_admin.php';
        break;

    case 'admin_plantation_form':
        AuthController::requireRole('admin');
        $plantation = isset($_GET['id']) ? $plantationController->trouverPlantation((int) $_GET['id']) : null;
        $erreurs = [];
        $saisie = $_POST;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $erreurs = $plantation === null
                ? $plantationController->ajouterPlantation($_POST)
                : $plantationController->modifierPlantation(array_merge($_POST, ['id' => $plantation->getId()]));
            if (empty($erreurs)) {
                $_SESSION['flash_success'] = $plantation === null ? 'Plantation ajoutée.' : 'Plantation mise à jour.';
                header('Location: index.php?action=admin_plantations');
                exit;
            }
        }
        $varietes = $plantationController->listerVarietes();
        $agriculteurs = $plantationController->listerAgriculteurs();
        $pageTitle = $plantation === null ? 'Nouvelle plantation' : 'Modifier la plantation';
        $currentPage = 'plantations';
        $contentView = __DIR__ . '/views/back/plantation_form.php';
        require __DIR__ . '/views/layout_admin.php';
        break;

    case 'admin_plantation_delete':
    case 'admin_variete_delete':
        AuthController::requireRole('admin');
        $retour = $action === 'admin_variete_delete' ? 'admin_varietes' : 'admin_plantations';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $erreurs = $action === 'admin_variete_delete'
                ? $plantationController->supprimerVariete((int) ($_POST['id'] ?? 0), $_POST['csrf_token'] ?? null)
                : $plantationController->supprimerPlantation((int) ($_POST['id'] ?? 0), $_POST['csrf_token'] ?? null);
            $_SESSION[empty($erreurs) ? 'flash_success' : 'flash_error'] = empty($erreurs) ? 'Suppression effectuée.' : $erreurs['_global'];
        }
        header('Location: index.php?action=' . $retour);
        exit;

    case 'admin_varietes':
        AuthController::requireRole('admin');
        $varietes = $plantationController->listerVarietes($_GET['famille'] ?? '');
        $pageTitle = 'Catalogue des variétés';
        $currentPage = 'plantations';
        $contentView = __DIR__ . '/views/back/varietes.php';
        require __DIR__ . '/views/layout_admin.php';
        break;

    case 'admin_variete_form':
        AuthController::requireRole('admin');
        $variete = isset($_GET['id']) ? $plantationController->trouverVariete((int) $_GET['id']) : null;
        $erreurs = [];
        $saisie = $_POST;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $erreurs = $variete === null
                ? $plantationController->ajouterVariete($_POST)
                : $plantationController->modifierVariete(array_merge($_POST, ['id' => $variete->getId()]));
            if (empty($erreurs)) {
                $_SESSION['flash_success'] = $variete === null ? 'Variété ajoutée au catalogue.' : 'Variété mise à jour.';
                header('Location: index.php?action=admin_varietes');
                exit;
            }
        }
        $pageTitle = $variete === null ? 'Nouvelle variété' : 'Modifier la variété';
        $currentPage = 'plantations';
        $contentView = __DIR__ . '/views/back/variete_form.php';
        require __DIR__ . '/views/layout_admin.php';
        break;

    case 'materiels':
        $categorie = $_GET['categorie'] ?? '';
        $materiels = $materielController->listerMateriels($categorie);
        $estAgriculteur = (($_SESSION['role'] ?? '') === 'agriculteur');
        $mesReservations = $estAgriculteur ? $materielController->listerReservations('', (int) $_SESSION['user_id']) : [];
        require __DIR__ . '/views/front/materiels.php';
        break;

    case 'reservation_form':
        AuthController::requireRole('agriculteur');
        $userId = (int) $_SESSION['user_id'];
        $reservation = isset($_GET['id']) ? $materielController->getReservation((int) $_GET['id']) : null;
        if ($reservation !== null && ($reservation->getUserId() !== $userId || !$reservation->estModifiable())) {
            header('Location: index.php?action=materiels');
            exit;
        }
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AuthController::verifyCsrf($_POST['csrf_token'] ?? null)) {
                $erreurs = ['Session expirée, veuillez réessayer.'];
            } elseif ($reservation === null) {
                $erreurs = $materielController->ajouterReservation($_POST, $userId);
            } else {
                $erreurs = $materielController->modifierReservation($reservation->getId(), $_POST, $userId);
            }
            if (empty($erreurs)) {
                $_SESSION['flash_success'] = 'Votre réservation a été enregistrée. Elle sera confirmée par l\'administrateur.';
                header('Location: index.php?action=materiels#mes-reservations');
                exit;
            }
        }
        $materiels = $materielController->listerMateriels();
        $materielChoisi = (int) ($_POST['materiel_id'] ?? ($reservation ? $reservation->getMaterielId() : ($_GET['materiel'] ?? 0)));
        $periodesReservees = $materielController->periodesReservees($reservation ? (int) $reservation->getId() : 0);
        require __DIR__ . '/views/front/reservation_form.php';
        break;

    case 'reservation_facture':
        if (!AuthController::isAuthenticated()) {
            header('Location: index.php?action=login');
            exit;
        }
        $reservation = $materielController->getReservation((int) ($_GET['id'] ?? 0));
        $estAdmin = (($_SESSION['role'] ?? '') === 'admin');
        if ($reservation === null || (!$estAdmin && $reservation->getUserId() !== (int) $_SESSION['user_id'])) {
            http_response_code(403);
            die('<h1>403 — Cette facture ne vous est pas accessible.</h1><a href="index.php?action=materiels">Retour</a>');
        }
        if ($reservation->getStatut() !== 'confirmee') {
            $_SESSION['flash_error'] = 'La facture est disponible uniquement pour une réservation confirmée.';
            header('Location: ' . ($estAdmin ? 'index.php?action=admin_reservations' : 'index.php?action=materiels#mes-reservations'));
            exit;
        }
        $materielFacture = $materielController->getMateriel($reservation->getMaterielId());
        $numeroFacture = $materielController->numeroFacture($reservation);
        require __DIR__ . '/views/front/reservation_facture.php';
        break;

    case 'reservation_annuler':
        AuthController::requireRole('agriculteur');
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && AuthController::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $erreurs = $materielController->annulerReservation((int) ($_POST['id'] ?? 0), (int) $_SESSION['user_id']);
            $_SESSION[empty($erreurs) ? 'flash_success' : 'flash_error'] = empty($erreurs) ? 'Réservation annulée.' : $erreurs[0];
        }
        header('Location: index.php?action=materiels#mes-reservations');
        exit;

    case 'admin_materiels':
        AuthController::requireRole('admin');
        $materielEdite = isset($_GET['edit']) ? $materielController->getMateriel((int) $_GET['edit']) : null;
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AuthController::verifyCsrf($_POST['csrf_token'] ?? null)) {
                $erreurs = ['Session expirée, veuillez réessayer.'];
            } elseif ($materielEdite === null) {
                $erreurs = $materielController->ajouterMateriel($_POST);
            } else {
                $erreurs = $materielController->modifierMateriel($materielEdite->getId(), $_POST);
            }
            if (empty($erreurs)) {
                $_SESSION['flash_success'] = $materielEdite === null ? 'Matériel ajouté.' : 'Matériel modifié.';
                header('Location: index.php?action=admin_materiels');
                exit;
            }
        }
        $materiels = $materielController->listerMateriels($_GET['categorie'] ?? '');
        $pageTitle = 'Équipements agricoles';
        $currentPage = 'materiels';
        $contentView = __DIR__ . '/views/back/materiels.php';
        require __DIR__ . '/views/layout_admin.php';
        break;

    case 'admin_materiel_supprimer':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && AuthController::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $erreurs = $materielController->supprimerMateriel((int) ($_POST['id'] ?? 0));
            $_SESSION[empty($erreurs) ? 'flash_success' : 'flash_error'] = empty($erreurs) ? 'Matériel supprimé.' : $erreurs[0];
        }
        header('Location: index.php?action=admin_materiels');
        exit;

    case 'admin_reservations':
        AuthController::requireRole('admin');
        $reservationEditee = isset($_GET['edit']) ? $materielController->getReservation((int) $_GET['edit']) : null;
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AuthController::verifyCsrf($_POST['csrf_token'] ?? null)) {
                $erreurs = ['Session expirée, veuillez réessayer.'];
            } elseif ($reservationEditee === null) {
                $erreurs = $materielController->ajouterReservation($_POST, (int) ($_POST['user_id'] ?? 0));
            } else {
                $erreurs = $materielController->modifierReservation($reservationEditee->getId(), $_POST);
            }
            if (empty($erreurs)) {
                $_SESSION['flash_success'] = $reservationEditee === null ? 'Réservation ajoutée.' : 'Réservation modifiée.';
                header('Location: index.php?action=admin_reservations');
                exit;
            }
        }
        $filtreStatut = $_GET['statut'] ?? '';
        $reservations = $materielController->listerReservations($filtreStatut);
        $materiels = $materielController->listerMateriels();
        $agriculteurs = $materielController->listerAgriculteurs();
        $pageTitle = 'Réservations de matériel';
        $currentPage = 'materiels';
        $contentView = __DIR__ . '/views/back/reservations.php';
        require __DIR__ . '/views/layout_admin.php';
        break;

    case 'admin_reservation_supprimer':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && AuthController::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $erreurs = $materielController->supprimerReservation((int) ($_POST['id'] ?? 0));
            $_SESSION[empty($erreurs) ? 'flash_success' : 'flash_error'] = empty($erreurs) ? 'Réservation supprimée.' : $erreurs[0];
        }
        header('Location: index.php?action=admin_reservations');
        exit;

    case 'diagnostics':
        $estAgriculteur = (($_SESSION['role'] ?? '') === 'agriculteur');
        $mesDiagnostics = $estAgriculteur ? $diagnosticController->listerDiagnostics(['user_id' => (int) $_SESSION['user_id']], true) : [];
        require __DIR__ . '/views/front/diagnostics.php';
        break;

    case 'diagnostic_form':
        AuthController::requireRole('agriculteur');
        $userId = (int) $_SESSION['user_id'];
        $diagnostic = isset($_GET['id']) ? $diagnosticController->trouverDiagnostic((int) $_GET['id']) : null;
        if ($diagnostic !== null && ($diagnostic->getUserId() !== $userId || $diagnostic->estValide())) {
            $_SESSION['flash_error'] = 'Ce diagnostic ne peut pas être modifié.';
            header('Location: index.php?action=diagnostics');
            exit;
        }
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AuthController::verifyCsrf($_POST['csrf_token'] ?? null)) {
                $erreurs = ['_global' => 'Session expirée, veuillez réessayer.'];
            } elseif ($diagnostic === null) {
                $erreurs = $diagnosticController->creerDiagnostic($_POST, $userId);
            } else {
                $erreurs = $diagnosticController->modifierDiagnostic($diagnostic->getId(), $_POST, $userId);
            }
            if (empty($erreurs)) {
                $_SESSION['flash_success'] = 'Analyse enregistrée : vos recommandations ont été générées.';
                header('Location: index.php?action=diagnostics#mes-diagnostics');
                exit;
            }
        }
        require __DIR__ . '/views/front/diagnostic_form.php';
        break;

    case 'diagnostic_rapport':
        if (!AuthController::isAuthenticated()) {
            header('Location: index.php?action=login');
            exit;
        }
        $diagnostic = $diagnosticController->trouverDiagnostic((int) ($_GET['id'] ?? 0));
        $estAdmin = (($_SESSION['role'] ?? '') === 'admin');
        if ($diagnostic === null || (!$estAdmin && $diagnostic->getUserId() !== (int) $_SESSION['user_id'])) {
            http_response_code(403);
            die('<h1>403 — Ce rapport ne vous est pas accessible.</h1><a href="index.php?action=diagnostics">Retour</a>');
        }
        $numeroRapport = sprintf('AP-DIAG-%s-%04d', str_replace('-', '', $diagnostic->getDateAnalyse()), $diagnostic->getId());
        require __DIR__ . '/views/front/diagnostic_rapport.php';
        break;

    case 'diagnostic_supprimer':
        AuthController::requireRole('agriculteur');
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && AuthController::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $erreurs = $diagnosticController->supprimerDiagnostic((int) ($_POST['id'] ?? 0), (int) $_SESSION['user_id']);
            $_SESSION[empty($erreurs) ? 'flash_success' : 'flash_error'] = empty($erreurs) ? 'Diagnostic supprimé.' : $erreurs['_global'];
        }
        header('Location: index.php?action=diagnostics#mes-diagnostics');
        exit;
        case 'admin_diagnostics':
        AuthController::requireRole('admin');
        $filtres = [
            'statut'    => $_GET['statut'] ?? '',
            'recherche' => trim($_GET['recherche'] ?? ''),
        ];
        $diagnostics = $diagnosticController->listerDiagnostics($filtres);
        $compteurs = $diagnosticController->compterParStatut();
        $pageTitle = 'Diagnostic des sols';
        $currentPage = 'diagnostics';
        $contentView = __DIR__ . '/views/back/diagnostics.php';
        require __DIR__ . '/views/layout_admin.php';
        break;

    case 'admin_diagnostic_form':
        AuthController::requireRole('admin');
        $diagnostic = isset($_GET['id']) ? $diagnosticController->trouverDiagnostic((int) $_GET['id']) : null;
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AuthController::verifyCsrf($_POST['csrf_token'] ?? null)) {
                $erreurs = ['_global' => 'Session expirée, veuillez réessayer.'];
            } elseif ($diagnostic === null) {
                $erreurs = $diagnosticController->creerDiagnostic($_POST, (int) ($_POST['user_id'] ?? 0));
            } else {
                $erreurs = $diagnosticController->modifierDiagnostic($diagnostic->getId(), $_POST);
            }
            if (empty($erreurs)) {
                $_SESSION['flash_success'] = $diagnostic === null ? 'Diagnostic ajouté avec ses recommandations automatiques.' : 'Diagnostic mis à jour.';
                header('Location: index.php?action=admin_diagnostics');
                exit;
            }
        }
        $agriculteurs = $diagnosticController->listerAgriculteurs();
        $pageTitle = $diagnostic === null ? 'Nouveau diagnostic' : 'Modifier le diagnostic';
        $currentPage = 'diagnostics';
        $contentView = __DIR__ . '/views/back/diagnostic_form.php';
        require __DIR__ . '/views/layout_admin.php';
        break;

    case 'admin_diagnostic_voir':
        AuthController::requireRole('admin');
        $diagnostic = $diagnosticController->trouverDiagnostic((int) ($_GET['id'] ?? 0));
        if ($diagnostic === null) {
            header('Location: index.php?action=admin_diagnostics');
            exit;
        }
        $recommandationEditee = isset($_GET['reco']) ? $diagnosticController->trouverRecommandation((int) $_GET['reco']) : null;
        if ($recommandationEditee !== null && $recommandationEditee->getDiagnosticId() !== $diagnostic->getId()) {
            $recommandationEditee = null;
        }
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AuthController::verifyCsrf($_POST['csrf_token'] ?? null)) {
                $erreurs = ['_global' => 'Session expirée, veuillez réessayer.'];
            } elseif ($recommandationEditee === null) {
                $erreurs = $diagnosticController->creerRecommandation($diagnostic->getId(), $_POST);
            } else {
                $erreurs = $diagnosticController->modifierRecommandation($recommandationEditee->getId(), $_POST);
            }
            if (empty($erreurs)) {
                $_SESSION['flash_success'] = $recommandationEditee === null ? 'Recommandation ajoutée.' : 'Recommandation modifiée.';
                header('Location: index.php?action=admin_diagnostic_voir&id=' . $diagnostic->getId());
                exit;
            }
        }
        $pageTitle = 'Diagnostic — ' . $diagnostic->getParcelle();
        $currentPage = 'diagnostics';
        $contentView = __DIR__ . '/views/back/diagnostic_voir.php';
        require __DIR__ . '/views/layout_admin.php';
        break;

    case 'admin_diagnostic_supprimer':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && AuthController::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $erreurs = $diagnosticController->supprimerDiagnostic((int) ($_POST['id'] ?? 0));
            $_SESSION[empty($erreurs) ? 'flash_success' : 'flash_error'] = empty($erreurs) ? 'Diagnostic supprimé avec ses recommandations.' : $erreurs['_global'];
        }
        header('Location: index.php?action=admin_diagnostics');
        exit;

    case 'admin_recommandation_supprimer':
        AuthController::requireRole('admin');
        $retour = 'index.php?action=admin_diagnostic_voir&id=' . (int) ($_POST['diagnostic_id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && AuthController::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $erreurs = $diagnosticController->supprimerRecommandation((int) ($_POST['id'] ?? 0));
            $_SESSION[empty($erreurs) ? 'flash_success' : 'flash_error'] = empty($erreurs) ? 'Recommandation supprimée.' : $erreurs['_global'];
        }
        header('Location: ' . $retour);
        exit;

    case 'ateliers':
        $themeChoisi = $_GET['theme'] ?? '';
        $ateliers = $atelierController->ateliers($themeChoisi, true);
        $agenda = $atelierController->sessions(['statut' => 'confirmee', 'a_venir' => true]);
        $estAgriculteur = (($_SESSION['role'] ?? '') === 'agriculteur');
        $mesSessions = $estAgriculteur ? $atelierController->sessions(['animateur' => (int) $_SESSION['user_id']]) : [];
        require __DIR__ . '/views/front/ateliers.php';
        break;

    case 'session_ics':
        $session = $atelierController->sessionPublique((int) ($_GET['id'] ?? 0));
        if ($session === null) {
            http_response_code(404);
            die('<h1>404 — Session introuvable ou non confirmée.</h1><a href="index.php?action=ateliers">Retour</a>');
        }
        header('Content-Type: text/calendar; charset=UTF-8');
        header('Content-Disposition: attachment; filename="atelier-' . $session->getId() . '.ics"');
        echo $atelierController->genererIcsSession($session);
        exit;

    case 'session_billet':
        $session = $atelierController->sessionPublique((int) ($_GET['id'] ?? 0));
        if ($session === null) {
            http_response_code(404);
            die('<h1>404 — Session introuvable ou non confirmée.</h1><a href="index.php?action=ateliers">Retour</a>');
        }
        $numeroBillet = $atelierController->numeroBillet($session);
        $schema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $lienBillet = $schema . '://' . $_SERVER['HTTP_HOST'] . strtok($_SERVER['REQUEST_URI'], '?') . '?action=session_billet&id=' . $session->getId();
        require __DIR__ . '/views/front/session_billet.php';
        break;

    case 'session_form':
        AuthController::requireRole('agriculteur');
        $animateurId = (int) $_SESSION['user_id'];
        $session = isset($_GET['id']) ? $atelierController->session((int) $_GET['id']) : null;
        if ($session !== null && ($session->getAnimateurId() !== $animateurId || !$session->estModifiableParAnimateur())) {
            $_SESSION['flash_error'] = 'Cette session ne peut plus être modifiée.';
            header('Location: index.php?action=ateliers#mes-sessions');
            exit;
        }
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AuthController::verifyCsrf($_POST['csrf_token'] ?? null)) {
                $erreurs = ['Session expirée, veuillez réessayer.'];
            } elseif ($session === null) {
                $erreurs = $atelierController->proposerSession($_POST, $animateurId);
            } else {
                $erreurs = $atelierController->modifierSession($session->getId(), $_POST, $animateurId);
            }
            if (!$erreurs) {
                $_SESSION['flash_success'] = 'Votre session a été enregistrée : elle sera publiée après confirmation.';
                header('Location: index.php?action=ateliers#mes-sessions');
                exit;
            }
        }
        $ateliers = $atelierController->ateliers('', true);
        $atelierChoisi = (int) ($_POST['atelier_id'] ?? ($session ? $session->getAtelierId() : ($_GET['atelier'] ?? 0)));
        require __DIR__ . '/views/front/session_form.php';
        break;

    case 'session_annuler':
        AuthController::requireRole('agriculteur');
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && AuthController::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $erreurs = $atelierController->annulerSession((int) ($_POST['id'] ?? 0), (int) $_SESSION['user_id']);
            $_SESSION[$erreurs ? 'flash_error' : 'flash_success'] = $erreurs ? $erreurs[0] : 'Session annulée.';
        }
        header('Location: index.php?action=ateliers#mes-sessions');
        exit;
case 'admin_ateliers':
        AuthController::requireRole('admin');
        $atelierEdite = isset($_GET['edit']) ? $atelierController->atelier((int) $_GET['edit']) : null;
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AuthController::verifyCsrf($_POST['csrf_token'] ?? null)) {
                $erreurs = ['Session expirée, veuillez réessayer.'];
            } elseif ($atelierEdite === null) {
                $erreurs = $atelierController->ajouterAtelier($_POST);
            } else {
                $erreurs = $atelierController->modifierAtelier($atelierEdite->getId(), $_POST);
            }
            if (!$erreurs) {
                $_SESSION['flash_success'] = $atelierEdite === null ? 'Atelier ajouté au catalogue.' : 'Atelier modifié.';
                header('Location: index.php?action=admin_ateliers');
                exit;
            }
        }
        $themeChoisi = $_GET['theme'] ?? '';
        $ateliers = $atelierController->ateliers($themeChoisi);
        $pageTitle = 'Ateliers écologiques';
        $currentPage = 'ateliers';
        $contentView = __DIR__ . '/views/back/ateliers.php';
        require __DIR__ . '/views/layout_admin.php';
        break;

    case 'admin_atelier_supprimer':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && AuthController::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $erreurs = $atelierController->supprimerAtelier((int) ($_POST['id'] ?? 0));
            $_SESSION[$erreurs ? 'flash_error' : 'flash_success'] = $erreurs ? $erreurs[0] : 'Atelier supprimé.';
        }
        header('Location: index.php?action=admin_ateliers');
        exit;

    case 'admin_sessions':
        AuthController::requireRole('admin');
        $sessionEditee = isset($_GET['edit']) ? $atelierController->session((int) $_GET['edit']) : null;
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AuthController::verifyCsrf($_POST['csrf_token'] ?? null)) {
                $erreurs = ['Session expirée, veuillez réessayer.'];
            } elseif ($sessionEditee === null) {
                $erreurs = $atelierController->proposerSession($_POST, (int) ($_POST['animateur_id'] ?? 0), 'confirmee');
            } else {
                $erreurs = $atelierController->modifierSession($sessionEditee->getId(), $_POST);
            }
            if (!$erreurs) {
                $_SESSION['flash_success'] = $sessionEditee === null ? 'Session planifiée et confirmée.' : 'Session modifiée.';
                header('Location: index.php?action=admin_sessions');
                exit;
            }
        }
        $filtres = [
            'atelier' => (int) ($_GET['atelier'] ?? 0),
            'statut'  => $_GET['statut'] ?? '',
        ];
        $sessions = $atelierController->sessions($filtres);
        $ateliers = $atelierController->ateliers();
        $animateurs = $atelierController->animateurs();
        $pageTitle = 'Sessions des ateliers';
        $currentPage = 'ateliers';
        $contentView = __DIR__ . '/views/back/sessions.php';
        require __DIR__ . '/views/layout_admin.php';
        break;

    case 'admin_session_supprimer':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && AuthController::verifyCsrf($_POST['csrf_token'] ?? null)) {
            $erreurs = $atelierController->supprimerSession((int) ($_POST['id'] ?? 0));
            $_SESSION[$erreurs ? 'flash_error' : 'flash_success'] = $erreurs ? $erreurs[0] : 'Session supprimée.';
        }
        header('Location: index.php?action=admin_sessions');
        exit;

    default:
        http_response_code(404);
        echo '<h1>404 — Page introuvable</h1><a href="index.php?action=home">Retour à l\'accueil</a>';
        break;
}