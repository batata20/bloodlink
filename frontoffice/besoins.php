<?php
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../controllers/NeedC.php';
require_once __DIR__ . '/../controllers/AdresseC.php';

$groupes = array_keys(labels()['blood']);
$groupe  = in_array($_GET['blood'] ?? '', $groupes, true) ? $_GET['blood'] : null;
$villeId       = filter_input(INPUT_GET, 'ville', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

$besoins      = (new NeedC())->besoinsFiltres($groupe, $villeId);
$villes   = (new AdresseC())->optionsVilles(); // les 24 gouvernorats

$titre = 'Besoins en sang | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <section class="wrap section">
        <h1>Besoins en sang</h1>

        <form class="filters" id="form-besoins" method="GET" action="besoins.php" data-api="api_besoins.php">
            <select name="blood" aria-label="Groupe sanguin">
                <option value="">Tous les groupes</option>
                <?php foreach ($groupes as $g): ?>
                    <option value="<?= e($g) ?>" <?= $groupe === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="ville" aria-label="Gouvernorat">
                <option value="">Toute la Tunisie</option>
                <?php foreach ($villes as $v): ?>
                    <option value="<?= (int) $v['id'] ?>" <?= $villeId === (int) $v['id'] ? 'selected' : '' ?>><?= e($v['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-secondary" type="submit">Filtrer</button>
        </form>

        <p id="info-besoins" class="muted" role="status" aria-live="polite"><?= count($besoins) ?> résultat(s)</p>
        <div class="grid" id="liste-besoins">
            <?php foreach ($besoins as $n) { require __DIR__ . '/partials/carte_besoin.php'; } ?>
        </div>
    </section>
</main>
<?php
require_once __DIR__ . '/partials/footer.php';
require_once __DIR__ . '/partials/scripts.php';
