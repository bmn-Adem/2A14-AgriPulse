<?php
/**
 * Layout du Back-Office.
 * Variables attendues (définies dans index.php) :
 *   $pageTitle   : titre de la page
 *   $currentPage : élément actif de la sidebar ('dashboard', 'users', ...)
 *   $contentView : chemin de la vue à afficher (views/back/...)
 */
require __DIR__ . '/partials/head.php';
?>
<div class="d-flex">
    <?php require __DIR__ . '/partials/sidebar.php'; ?>
    <div class="flex-grow-1 d-flex flex-column min-vh-100">
        <?php require __DIR__ . '/partials/header.php'; ?>
        <main class="flex-grow-1 py-4">
            <?php require $contentView; ?>
        </main>
        <?php require __DIR__ . '/partials/footer.php'; ?>
    </div>
</div>
<?php require __DIR__ . '/partials/scripts.php'; ?>
