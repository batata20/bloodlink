<header class="topnav">
    <div class="wrap topnav-inner">
        <a class="brand" href="<?= e(front('centres.php')) ?>">
            <img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="34" height="34">
            BloodLink
        </a>
        <button class="menu-toggle" type="button" aria-label="Menu" aria-expanded="false">&#9776;</button>
        <nav class="nav-links" aria-label="Navigation principale">
            <label class="language-choice" for="bloodlink-language">Langue
                <select id="bloodlink-language" aria-label="Langue">
                    <option value="fr">Français</option><option value="en">English</option><option value="ar">العربية</option>
                </select>
            </label>
            <a class="<?= navActive('centres.php') ?>" href="<?= e(front('centres.php')) ?>" data-i18n="nav_centres">Centres</a>
            <a class="<?= navActive('besoins.php') ?>" href="<?= e(front('besoins.php')) ?>" data-i18n="nav_needs">Besoins</a>
            <a class="<?= navActive('couverture.php') ?>" href="<?= e(front('couverture.php')) ?>" data-i18n="nav_coverage">Couverture</a>
        </nav>
    </div>
</header>
