<?php
/**
 * Views/back/layout.php : layout unique du Back Office (atelier template, partie 2, étape 8).
 *
 * Variables attendues :
 *   $content string  HTML propre à la page (déjà rendu, via Controller::renderBack() ou fin.php)
 *   $titre   string  titre de l'onglet et de la barre du haut
 */
$currentPage = pageCourante();

require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/sidebar.php';
?>
<div class="main">
    <?php require_once __DIR__ . '/partials/header.php'; ?>
    <main class="content">
        <?= $content ?>
    </main>
    <?php require_once __DIR__ . '/partials/footer.php'; ?>
</div>
<?php require_once __DIR__ . '/partials/scripts.php'; ?>
