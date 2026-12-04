<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/BloodRequestC.php';
require_once __DIR__ . '/../../Controllers/DonationC.php';

AuthC::requireStaff();
$estAdmin = AuthC::hasRole('admin');

$nbDemandes = count((new BloodRequestC())->listeRequests());
$nbDons = $estAdmin ? count((new DonationC())->listeDonations()) : 0;
require_once __DIR__ . '/../../Controllers/DashboardC.php';

AuthC::requireStaff();
$estAdmin = AuthC::hasRole('admin');
$scope = AuthC::centreScope(false);

$dc = new DashboardC();
$stats = $dc->statistiques($estAdmin, $scope);
$besoinsGroupe   = $dc->besoinsParGroupePct($scope);
$besoinsUrgence  = $dc->besoinsParUrgence($scope);
$resaStatut      = $dc->reservationsParStatutPct($scope);
$donneursGroupe  = $dc->donneursParGroupe($scope);
$resaCentre      = $estAdmin ? $dc->reservationsParCentre() : [];
$centresGouv     = $estAdmin ? $dc->centresParGouvernorat() : [];
$centresStatut   = $estAdmin ? $dc->centresParStatut() : [];
$comptesRole     = $estAdmin ? $dc->comptesParRole() : [];
$dernieres = $dc->dernieresReservations($scope);
$centresEnAttente = $estAdmin ? $dc->centresEnAttente() : [];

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
<?php if (!$estAdmin && $scope === null): ?>
    <div class="alert alert-error">Votre compte n'est rattaché à aucun centre : demandez à l'administrateur de l'associer à votre centre (Comptes &rarr; Modifier).</div>
<?php endif; ?>

<section class="stats-grid">
    <?php foreach ($stats as [$libelle, $valeur, $ton]): ?>
        <div class="stat-card">
            <div class="label"><?= e($libelle) ?></div>
            <div class="value <?= e($ton) ?>"><?= (int) $valeur ?></div>
        </div>
    <?php endforeach; ?>
</section>

<section class="two-cols">
    <div class="card">
        <h2>Besoins par groupe sanguin <small class="muted">(part des poches demandées)</small></h2>
        <?= barresPourcentage($besoinsGroupe, fn($k) => e($k), 'poches') ?>
    </div>
    <div class="card">
        <h2>Besoins par niveau d'urgence <small class="muted">(part des poches)</small></h2>
        <?= barresPourcentage($besoinsUrgence, fn($k) => badge('urgency', $k), 'poches') ?>
    </div>
    <div class="card">
        <h2>Réservations par statut</h2>
        <?= barresPourcentage($resaStatut, fn($k) => badge('reservation', $k), 'réservations') ?>
    </div>
    <div class="card">
        <h2><?= $estAdmin ? 'Donneurs par groupe sanguin' : 'Donneurs de mon centre par groupe sanguin' ?></h2>
        <?= barresPourcentage($donneursGroupe, fn($k) => e($k === 'none' ? 'Non renseigné' : groupeSanguinTexte($k)), 'donneurs') ?>
    </div>
<?php if ($estAdmin): ?>
    <div class="card">
        <h2>Réservations par centre</h2>
        <?= barresPourcentage($resaCentre, fn($k) => e(mb_strimwidth($k, 0, 22, '…')), 'réservations') ?>
    </div>
    <div class="card">
        <h2>Centres par gouvernorat</h2>
        <?= barresPourcentage($centresGouv, fn($k) => e($k), 'centres') ?>
    </div>
    <div class="card">
        <h2>Centres par statut</h2>
        <?= barresPourcentage($centresStatut, fn($k) => badge('centre', $k), 'centres') ?>
    </div>
    <div class="card">
        <h2>Comptes par rôle</h2>
        <?= barresPourcentage($comptesRole, fn($k) => badge('role', $k), 'comptes') ?>
    </div>
<?php endif; ?>
</section>

<section class="card">
    <h2>Dernières réservations</h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Donneur</th><th>Centre</th><th>Date</th><th>Statut</th></tr></thead>
            <tbody>
                <?php foreach ($dernieres as $r): ?>
                    <tr>
                        <td><?= e($r['donor']) ?></td>
                        <td><?= e($r['centre']) ?></td>
                        <td><?= e(dateFr($r['donation_date'])) ?></td>
                        <td><?= badge('reservation', $r['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (!$dernieres): ?><p class="muted">Aucune réservation.</p><?php endif; ?>
</section>

<?php if ($centresEnAttente): ?>
<section class="card">
    <h2>Centres à valider</h2>
    <?php foreach ($centresEnAttente as $c): ?>
        <p>
            <?= e($c['name']) ?>
            <a class="btn btn-sm" href="<?= e(back('centres/modifier_centre.php?id=' . (int) $c['id'])) ?>">Examiner</a>
        </p>
    <?php endforeach; ?>
</section>
<?php endif; ?>
<?php require_once __DIR__ . '/partials/fin.php'; ?>
