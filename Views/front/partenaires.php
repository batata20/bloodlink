<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/SponsorC.php';
$recherche = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 120) : '';
$erreur = false;
try {
    $partenaires = (new SponsorC())->partenairesActifs($recherche);
} catch (PDOException $e) {
    error_log($e->getMessage());
    $partenaires = [];
    $erreur = true;
}
$titre = 'Nos partenaires | BloodLink';
require __DIR__ . '/partials/head.php';
require __DIR__ . '/partials/spinner.php';
require __DIR__ . '/partials/navbar.php';
?>
<link rel="stylesheet" href="<?= e(url('assets/css/module3-sponsors.css')) ?>">
<main class="site-main bl-partners">
    <section class="bl-partners-intro">
        <div class="wrap">
            <h1>Nos partenaires</h1>
            <p>Découvrez les organisations qui soutiennent les actions de don de sang.</p>
        </div>
    </section>
    <section class="wrap section">
        <form class="bl-partners-filter" method="GET" action="partenaires.php">
            <div>
                <label for="q">Rechercher par nom ou secteur</label>
                <input id="q" name="q" type="search" maxlength="120" value="<?= e($recherche) ?>" placeholder="Ex. Santé">
            </div>
            <button class="btn btn-primary" type="submit">Rechercher</button>
            <?php if ($recherche !== ''): ?><a class="btn" href="partenaires.php">Réinitialiser</a><?php endif; ?>
        </form>
        <?php if ($erreur): ?>
            <p class="alert alert-error" role="alert">Les partenaires sont momentanément indisponibles.</p>
        <?php elseif (!$partenaires): ?>
            <p class="card">Aucun partenaire actif ne correspond à votre recherche.</p>
        <?php else: ?>
            <p class="muted"><?= count($partenaires) ?> partenaire(s) actif(s)</p>
            <div class="bl-partner-grid">
                <?php foreach ($partenaires as $p): ?>
                    <article class="bl-partner-card">
                        <div class="bl-partner-brand">
                            <?php if (!empty($p['has_logo'])): ?>
                                <img class="bl-logo bl-logo-public" src="logo_sponsor.php?id=<?= (int) $p['id'] ?>" alt="Logo de <?= e($p['name']) ?>" loading="lazy">
                            <?php else: ?>
                                <span class="bl-logo bl-logo-public bl-logo-placeholder" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($p['name'], 0, 2))) ?></span>
                            <?php endif; ?>
                            <span class="badge badge-active">Partenaire actif</span>
                        </div>
                        <div class="bl-partner-content">
                            <?php if ($p['sector'] !== ''): ?><p class="bl-partner-sector"><?= e($p['sector']) ?></p><?php endif; ?>
                            <h2><?= e($p['name']) ?></h2>
                            <?php if (!empty($p['description'])): ?>
                                <p class="bl-description"><?= e($p['description']) ?></p>
                            <?php endif; ?>
                            <?php if ($p['address'] !== ''): ?>
                                <p class="bl-partner-location"><strong>Adresse :</strong> <?= e($p['address']) ?></p>
                            <?php endif; ?>
                            <div class="bl-partner-footer">
                                <p class="muted">Partenariat du <?= e(dateFr($p['start_date'])) ?> au <?= e(dateFr($p['end_date'])) ?></p>
                                <?php if (Sponsor::siteWebValide($p['website'])): ?>
                                    <a class="btn btn-secondary" href="<?= e($p['website']) ?>" target="_blank" rel="noopener noreferrer">Visiter le site web ↗</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>
<?php
require __DIR__ . '/partials/footer.php';
require __DIR__ . '/partials/scripts.php';
