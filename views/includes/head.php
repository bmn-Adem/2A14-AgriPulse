<?php
$pageTitle = $pageTitle ?? 'AgriPulse — Plateforme Agricole Tunisienne';
$currentAction = $_GET['action'] ?? 'home';
$isAuth = isset($_SESSION['user_id'], $_SESSION['role']);
$userRole = $_SESSION['role'] ?? '';
$userName = trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? ''));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="public/assets/css/front.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">
