<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/GouvernoratC.php';

$lignes = (new GouvernoratC())->tableauCouverture();
// Les gouvernorats les plus en difficulté d'abord
$ordre = ['critique' => 0, 'tendu' => 1, 'non_couvert' => 2, 'stable' => 3];
usort($lignes, fn($a, $b) => [$ordre[$a['tension']], -$a['ratio'], $a['name']] <=> [$ordre[$b['tension']], -$b['ratio'], $b['name']]);

$titre = 'Tension par gouvernorat | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <section class="wrap section">
        <p><a href="<?= e(front('centres.php')) ?>">&larr; Les centres de collecte</a></p>
        <h1>Où donner en priorité ?</h1>
        <p class="muted">La tension compare les poches de sang demandées à la capacité d'accueil par jour des centres validés.</p>
        <div class="grid">
            <?php foreach ($lignes as $l): ?>
            <article class="card tension-card tension-<?= e($l['tension']) ?>">
                <h3><?= e($l['name']) ?></h3>
                <p><?= badge('tension', $l['tension']) ?></p>
                <p class="muted">
                    <?= (int) $l['nb_valides'] ?> centre(s) · <?= (int) $l['capacite'] ?> donneurs / jour<br>
                    <?= (int) $l['poches'] ?> poches demandées · <?= (int) $l['urgents'] ?> besoin(s) urgent(s)
                </p>
                <a href="<?= e(front('centres.php?gov=' . (int) $l['id'])) ?>">
                    <?= (int) $l['nb_valides'] > 0 ? 'Voir les centres' : 'Trouver le centre le plus proche' ?>
                </a>
            </article>
            <?php endforeach; ?>
        </div>
    </section>
</main>
<?php
require_once __DIR__ . '/partials/footer.php';
require_once __DIR__ . '/partials/scripts.php';
