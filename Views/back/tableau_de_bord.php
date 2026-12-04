<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/BloodRequestC.php';
require_once __DIR__ . '/../../Controllers/DonationC.php';

AuthC::requireStaff();
$estAdmin = AuthC::hasRole('admin');

$nbDemandes = count((new BloodRequestC())->listeRequests());
$nbDons = $estAdmin ? count((new DonationC())->listeDonations()) : 0;

$titre = 'Tableau de bord | BloodLink Admin';
require_once __DIR__ . '/partials/debut.php';
?>
<?= pullFlash() ?>
<section class="stats-grid">
    <div class="stat-card"><div class="label">Demandes de sang</div><div class="value"><?= (int) $nbDemandes ?></div></div>
    <?php if ($estAdmin): ?>
        <div class="stat-card"><div class="label">Dons</div><div class="value"><?= (int) $nbDons ?></div></div>
    <?php endif; ?>
</section>
<section class="card">
    <p>
        <a class="btn btn-primary" href="<?= e(url('Views/back/demandes/liste_demandes.php')) ?>">Gérer les demandes</a>
        <?php if ($estAdmin): ?>
            <a class="btn btn-secondary" href="<?= e(url('Views/back/dons/liste_dons.php')) ?>">Gérer les dons</a>
        <?php endif; ?>
    </p>
</section>
<?php require_once __DIR__ . '/partials/fin.php'; ?>
