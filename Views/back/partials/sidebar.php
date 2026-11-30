<?php
// Menu réduit au module 2.
$currentPage = $currentPage ?? pageCourante();
$menuBack = [
    ['centres', 'Centres', '&#127973;', 'Views/back/centres/liste_centres.php'],
    ['gouvernorats', 'Gouvernorats', '&#127757;', 'Views/back/gouvernorats/liste_gouvernorats.php'],
    ['besoins', 'Besoins en sang', '&#128137;', 'Views/back/besoins/liste_besoins.php'],
];
?>
<aside class="sidebar">
    <div class="brand"><span class="dot"></span> BloodLink Admin</div>
    <nav>
        <?php foreach ($menuBack as [$dossier, $libelle, $icone, $page]): ?>
            <a href="<?= e(url($page)) ?>" class="<?= isActive($dossier, $currentPage) ?>"><span class="icon"><?= $icone ?></span> <?= e($libelle) ?></a>
        <?php endforeach; ?>
        <a href="<?= e(front('centres.php')) ?>"><span class="icon">&#8617;</span> Front Office</a>
    </nav>
</aside>
