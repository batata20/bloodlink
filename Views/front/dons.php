<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/DonationC.php';

$groupes = array_keys(labels()['blood']);
$groupe  = in_array($_GET['blood'] ?? '', $groupes, true) ? $_GET['blood'] : null;
$kind    = array_key_exists($_GET['kind'] ?? '', labels()['donation_kind']) ? $_GET['kind'] : null;
$moi     = AuthC::isAuthenticated() ? (int) $_SESSION['user_id'] : null;
$mes     = $moi !== null && ($_GET['mine'] ?? '') === '1';

$dons = (new DonationC())->donationsPubliques($groupe, $mes ? $moi : null, $kind);

$titre = 'Dons de sang | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <section class="wrap section">
        <?= pullFlash() ?>
        <h1>Dons</h1>
        <p class="muted">Des donneurs proposent du sang ou de l'argent. Chacun choisit d'afficher ses informations ou de rester anonyme.</p>

        <form class="filters" method="GET" action="dons.php">
            <select name="kind" aria-label="Type de don">
                <option value="">Sang et argent</option>
                <?php foreach (labels()['donation_kind'] as $cle => $texte): ?>
                    <option value="<?= e($cle) ?>" <?= $kind === $cle ? 'selected' : '' ?>><?= e($texte) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="blood" aria-label="Groupe sanguin">
                <option value="">Tous les groupes</option>
                <?php foreach ($groupes as $g): ?>
                    <option value="<?= e($g) ?>" <?= $groupe === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($moi !== null): ?>
                <label class="inline-check"><input type="checkbox" name="mine" value="1" <?= $mes ? 'checked' : '' ?>> Mes dons</label>
            <?php endif; ?>
            <button class="btn btn-secondary" type="submit">Filtrer</button>
            <a class="btn btn-primary" href="<?= e(front('ajouter_don.php')) ?>">+ Faire un don</a>
        </form>

        <p class="muted" role="status"><?= count($dons) ?> don(s)</p>
        <div class="grid">
            <?php foreach ($dons as $d) { require __DIR__ . '/partials/carte_don.php'; } ?>
        </div>
        <?php if (!$dons): ?><p>Aucun don pour le moment.</p><?php endif; ?>
    </section>
</main>
<?php
require_once __DIR__ . '/partials/footer.php';
require_once __DIR__ . '/partials/scripts.php';
