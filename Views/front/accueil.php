<?php
require_once __DIR__ . '/../../init.php';

$titre = 'BloodLink | Demandes de sang et dons';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <section class="hero">
        <div class="wrap hero-inner">
            <div>
                <h1>Donnez votre sang, sauvez des vies</h1>
                <p>Publiez une demande de sang ou proposez un don (sang ou argent), en restant anonyme si vous le souhaitez.</p>
                <a class="btn btn-primary" href="<?= e(front('demandes.php')) ?>">Demandes de sang</a>
                <a class="btn btn-secondary" href="<?= e(front('dons.php')) ?>">Dons</a>
            </div>
            <img class="hero-drop" src="<?= e(url('assets/img/logo.svg')) ?>" width="170" height="170" alt="Logo BloodLink">
        </div>
    </section>
</main>
<?php
require_once __DIR__ . '/partials/footer.php';
require_once __DIR__ . '/partials/scripts.php';
