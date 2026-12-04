<?php

$role = $_SESSION['role'] ?? '';
$currentPage = $currentPage ?? pageCourante();
$menuBack = [
    ['demandes', 'Demandes de sang', '&#127384;', 'staff', 'Views/back/demandes/liste_demandes.php'],
    ['dons', 'Dons', '&#127873;', 'admin', 'Views/back/dons/liste_dons.php'],
];
?>

<aside class="sidebar">
    <div class="brand"><span class="dot"></span> BloodLink Admin</div>
    <nav>
        <a href="<?= e(back('tableau_de_bord.php')) ?>" class="<?= isActive('tableau_de_bord', $currentPage) ?>"><span class="icon">&#9632;</span> Tableau de bord</a>
        <?php foreach ($menuBack as [$dossier, $libelle, $icone, $acces, $page]): ?>
            <?php if ($acces === 'staff' || $role === 'admin'): ?>
                <a href="<?= e(url($page)) ?>" class="<?= isActive($dossier, $currentPage) ?>"><span class="icon"><?= $icone ?></span> <?= e($libelle) ?></a>
            <?php endif; ?>
        <?php endforeach; ?>
        <a href="<?= e(front('mon_compte.php')) ?>"><span class="icon">&#128100;</span> Mon profil</a>
        <a href="<?= e(front('accueil.php')) ?>"><span class="icon">&#8617;</span> Retour au site</a>
    </nav>
    <div class="sidebar-footer">
        <div class="who"><?= e($_SESSION['username'] ?? '') ?></div>
        <div class="role-tag"><?= e(labels()['role'][$role] ?? '') ?></div>
        <form method="POST" action="<?= e(front('deconnexion.php')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="logout">Déconnexion</button>
        </form>
    </div>
</aside>
