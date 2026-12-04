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
<main class="site-main">
    <section class="wrap section">
        <h1>Nos partenaires</h1>
        <p>Découvrez les organisations qui soutiennent les actions de don de sang.</p>
        <form class="filters" method="GET" action="partenaires.php">
            <label for="q">Nom du partenaire</label>
            <input id="q" name="q" type="search" maxlength="120" value="<?= e($recherche) ?>">
            <button class="btn btn-secondary" type="submit">Rechercher</button>
            <a class="btn" href="partenaires.php">Réinitialiser</a>
        </form>
        <?php if ($erreur): ?>
            <p role="alert">Les partenaires sont momentanément indisponibles.</p>
        <?php elseif (!$partenaires): ?>
            <p>Aucun partenaire actif ne correspond à votre recherche.</p>
        <?php endif; ?>
        <div class="grid">
            <?php foreach ($partenaires as $partenaire): ?>
                <article class="card need-card">
                    <h3><?= e($partenaire['name']) ?></h3>
                    <p class="muted">Partenaire BloodLink · Contrat en cours de validité</p>
                    <p class="muted">Partenariat du <?= e(dateFr($partenaire['start_date'])) ?> au <?= e(dateFr($partenaire['end_date'])) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
</main>
<?php
require __DIR__ . '/partials/footer.php';
require __DIR__ . '/partials/scripts.php';
