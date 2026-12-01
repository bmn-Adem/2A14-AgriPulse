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

$authController = new AuthController();
$userController = new UserController();
$recolteController = new RecolteController();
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
        $onglet = ($_GET['onglet'] ?? 'recoltes') === 'saisons' ? 'saisons' : 'recoltes';
        $filtreSaison = (int) ($_GET['saison'] ?? 0);
        $filtreQualite = trim($_GET['qualite'] ?? '');
        $recherche = trim($_GET['search'] ?? '');
        $saisons = $recolteController->getAllSaisons();
        $recoltes = $recolteController->getAllRecoltes($filtreSaison, $filtreQualite, $recherche);
        $agriculteurs = $recolteController->getAgriculteurs();
        $statsRecoltes = $recolteController->getStatistiques();
        $pageTitle = 'Récoltes & Rendements';
        $currentPage = 'recoltes';
        $contentView = __DIR__ . '/views/back/recoltes.php';
        require __DIR__ . '/views/layout_admin.php';
        break;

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

    default:
        http_response_code(404);
        echo '<h1>404 — Page introuvable</h1><a href="index.php?action=home">Retour à l\'accueil</a>';
        break;
}