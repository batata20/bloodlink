<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/BloodRequestC.php';

$groupes = array_keys(labels()['blood']);
$statuts = array_keys(labels()['request']);
$groupe  = in_array($_GET['blood'] ?? '', $groupes, true) ? $_GET['blood'] : null;
$statut  = in_array($_GET['status'] ?? '', $statuts, true) ? $_GET['status'] : null;
$moi     = AuthC::isAuthenticated() ? (int) $_SESSION['user_id'] : null;
$mes     = $moi !== null && ($_GET['mine'] ?? '') === '1';

$demandes = (new BloodRequestC())->demandesFiltrees($groupe, $statut, $mes ? $moi : null);

$titre = 'Demandes de sang | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <section class="wrap section">
        <?= pullFlash() ?>
        <h1>Demandes de sang</h1>
        <p class="muted">Un proche a besoin de sang ? Publiez votre demande : les donneurs la verront et pourront vous aider.</p>

        <form class="filters" method="GET" action="demandes.php">
            <select name="blood" aria-label="Groupe sanguin">
                <option value="">Tous les groupes</option>
                <?php foreach ($groupes as $g): ?>
                    <option value="<?= e($g) ?>" <?= $groupe === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="status" aria-label="Statut">
                <option value="">Tous les statuts</option>
                <?php foreach (labels()['request'] as $cle => $texte): ?>
                    <option value="<?= e($cle) ?>" <?= $statut === $cle ? 'selected' : '' ?>><?= e($texte) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($moi !== null): ?>
                <label class="inline-check"><input type="checkbox" name="mine" value="1" <?= $mes ? 'checked' : '' ?>> Mes demandes</label>
            <?php endif; ?>
            <button class="btn btn-secondary" type="submit">Filtrer</button>
            <a class="btn btn-primary" href="<?= e(front('ajouter_demande.php')) ?>">+ Nouvelle demande</a>
        </form>

        <p class="muted" role="status"><?= count($demandes) ?> demande(s)</p>
        <div class="grid">
            <?php foreach ($demandes as $d) { require __DIR__ . '/partials/carte_demande.php'; } ?>
        </div>
        <?php if (!$demandes): ?><p>Aucune demande pour le moment.</p><?php endif; ?>
    </section>
</main>
<?php
require_once __DIR__ . '/partials/footer.php';
require_once __DIR__ . '/partials/scripts.php';
