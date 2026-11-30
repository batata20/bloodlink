<header class="topnav">
    <div class="wrap topnav-inner">
        <a class="brand" href="<?= e(front('centres.php')) ?>">
            <img src="<?= e(url('assets/img/logo.svg')) ?>" alt="" width="34" height="34">
            BloodLink
        </a>
        <button class="menu-toggle" type="button" aria-label="Menu" aria-expanded="false">&#9776;</button>
        <nav class="nav-links" aria-label="Navigation principale">
            <a class="<?= navActive('centres.php') ?>" href="<?= e(front('centres.php')) ?>">Centres</a>
            <a class="<?= navActive('besoins.php') ?>" href="<?= e(front('besoins.php')) ?>">Besoins</a>
            <a class="<?= navActive('couverture.php') ?>" href="<?= e(front('couverture.php')) ?>">Tension par gouvernorat</a>
            <a class="btn btn-primary" href="<?= e(back('centres/liste_centres.php')) ?>">Back Office</a>
        </nav>
    </div>
</header>
