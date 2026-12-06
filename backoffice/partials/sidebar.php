<?php
// Menu réduit au module 2.
$currentPage = $currentPage ?? pageCourante();
$menuBack = [
    ['centres', 'Centres', '&#127973;', 'backoffice/centres/liste_centres.php'],
    ['adresses', 'Adresses', '&#127757;', 'backoffice/adresses/liste_adresses.php'],
    ['besoins', 'Besoins en sang', '&#128137;', 'backoffice/besoins/liste_besoins.php'],
];
?>
<aside class="sidebar">
    <div class="brand"><span class="dot"></span> BloodLink Admin</div>
    <nav>
        <?php foreach ($menuBack as [$dossier, $libelle, $icone, $page]): ?>
            <a href="<?= e(url($page)) ?>" class="<?= isActive($dossier, $currentPage) ?>"><span class="icon"><?= $icone ?></span> <?= e($libelle) ?></a>
        <?php endforeach; ?>
        <a href="<?= e(front('centres.php')) ?>"><span class="icon">&#8617;</span> Front Office</a>
        <form class="sidebar-logout" action="<?= e(back('deconnexion.php')) ?>" method="POST">
            <?= csrf_field() ?>
            <button class="btn" type="submit">Se déconnecter</button>
        </form>
    </nav>
</aside>
