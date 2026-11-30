<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/CentreC.php';
require_once __DIR__ . '/_filtres_centres.php';

$filtres = lireFiltresCentres($_GET);
[$centres, $message] = rechercheAvecRepli(new CentreC(), $filtres);
$gouvernorats = (new GouvernoratC())->options();

$titre = 'Centres de collecte | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <section class="wrap section">
        <h1>Centres de collecte</h1>
        <p><a href="<?= e(front('couverture.php')) ?>">Voir la carte de tension par gouvernorat &rarr;</a></p>

        <form class="filters" id="form-centres" method="GET" action="centres.php" data-api="api_centres.php" novalidate>
            <input type="search" name="q" value="<?= e($filtres['q']) ?>" maxlength="60" placeholder="Nom ou adresse" aria-label="Nom ou adresse">
            <select name="gov" aria-label="Gouvernorat">
                <option value="">Toute la Tunisie</option>
                <?php foreach ($gouvernorats as $g): ?>
                    <option value="<?= (int) $g['id'] ?>" <?= $filtres['gouvernorat'] === (int) $g['id'] ? 'selected' : '' ?>><?= e($g['label']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="region" aria-label="Région">
                <option value="">Toutes les régions</option>
                <?php foreach (labels()['region'] as $k => $texte): ?>
                    <option value="<?= e($k) ?>" <?= $filtres['region'] === $k ? 'selected' : '' ?>><?= e($texte) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="groupe" aria-label="Mon groupe sanguin">
                <option value="">Mon groupe sanguin</option>
                <?php foreach (labels()['blood'] as $k => $texte): ?>
                    <option value="<?= e($k) ?>" <?= $filtres['groupe'] === $k ? 'selected' : '' ?>><?= e($texte) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-secondary" type="submit">Filtrer</button>
            <button class="btn btn-primary" type="button" id="btn-proximite" hidden>Près de moi</button>
        </form>
        <p class="muted">En choisissant votre groupe, seuls les centres que vous pouvez aider sont affichés, les plus
            demandeurs en premier. La compatibilité est indicative (globules rouges) : l'équipe médicale décide.</p>

        <p id="info-centres" class="muted" role="status" aria-live="polite"><?= e($message) ?></p>
        <div class="grid" id="liste-centres">
            <?php foreach ($centres as $c) { require __DIR__ . '/partials/carte_centre.php'; } ?>
        </div>
    </section>
</main>
<?php
require_once __DIR__ . '/partials/footer.php';
require_once __DIR__ . '/partials/scripts.php';
