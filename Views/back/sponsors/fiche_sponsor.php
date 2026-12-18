<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/SponsorC.php';
AuthC::requireRole('admin');
$id = (int) ($_GET['id'] ?? 0);
$s = (new SponsorC())->getSponsor($id);
if (!$s) {
    afficherErreur(404);
}
$titre = 'Fiche sponsor | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
?>
<link rel="stylesheet" href="<?= e(url('assets/css/module3-sponsors.css')) ?>">
<section class="card bl-sponsor-detail">
    <a href="liste_sponsors.php">← Retour aux sponsors</a>
    <div class="bl-sponsor-header">
        <?php if (!empty($s['has_logo'])): ?>
            <img class="bl-logo bl-logo-large" src="logo_sponsor.php?id=<?= $id ?>" alt="Logo de <?= e($s['name']) ?>">
        <?php else: ?>
            <span class="bl-logo bl-logo-large bl-logo-placeholder" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($s['name'], 0, 2))) ?></span>
        <?php endif; ?>
        <div>
            <h2><?= e($s['name']) ?></h2>
            <p class="muted"><?= e($s['sector'] ?: 'Secteur non renseigné') ?></p>
            <?= $s['contract_status'] ? badge('contract', $s['contract_status']) : '<span class="badge">Sans contrat</span>' ?>
        </div>
        <a class="btn btn-primary" href="modifier_sponsor.php?id=<?= $id ?>">Modifier la fiche</a>
    </div>
    <h3>Présentation</h3>
    <p class="bl-description"><?= e($s['description'] ?: 'Aucune présentation renseignée.') ?></p>
    <div class="bl-detail-grid">
        <section class="bl-detail-panel">
            <h3>Coordonnées professionnelles</h3>
            <dl>
                <dt>E-mail</dt><dd><?= e($s['email'] ?: 'Non renseigné') ?></dd>
                <dt>Téléphone</dt><dd><?= e($s['phone'] ?: 'Non renseigné') ?></dd>
                <dt>Adresse</dt><dd><?= e($s['address'] ?: 'Non renseignée') ?></dd>
                <dt>Site web</dt><dd>
                    <?php if (Sponsor::siteWebValide($s['website'])): ?>
                        <a href="<?= e($s['website']) ?>" target="_blank" rel="noopener noreferrer"><?= e($s['website']) ?></a>
                    <?php else: ?>Non renseigné<?php endif; ?>
                </dd>
            </dl>
        </section>
        <section class="bl-detail-panel">
            <h3>Contrat de partenariat</h3>
            <?php if ($s['contract_id']): ?>
                <dl>
                    <dt>Référence</dt><dd><?= e($s['contrat']) ?></dd>
                    <dt>Période</dt><dd><?= e(dateFr($s['start_date'])) ?> – <?= e(dateFr($s['end_date'])) ?></dd>
                    <dt>Montant</dt><dd><?= e(number_format((float) $s['amount'], 2, ',', ' ')) ?> DT</dd>
                </dl>
                <a class="btn btn-secondary" href="../contrats/modifier_contrat.php?id=<?= (int) $s['contract_id'] ?>">Consulter le contrat</a>
            <?php else: ?>
                <p class="muted">Aucun contrat associé.</p>
                <a class="btn" href="../contrats/ajouter_contrat.php">Ajouter un contrat</a>
            <?php endif; ?>
        </section>
    </div>
</section>
<?php require_once __DIR__ . '/../partials/fin.php'; ?>
