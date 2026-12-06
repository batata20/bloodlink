<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/EvenementC.php';

$recherche = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 120) : '';
$type = array_key_exists($_GET['type'] ?? '', labels()['evenement_type']) ? $_GET['type'] : null;

$erreur = false;
try {
    $evenements = (new EvenementC())->evenementsAVenir($recherche, $type);
} catch (PDOException $e) {
    error_log($e->getMessage());
    $evenements = [];
    $erreur = true;
}

$titre = 'Événements | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <section class="wrap section">
        <h1>Événements</h1>
        <p class="muted">Collectes, campagnes et actions de sensibilisation à venir, avec le lieu où elles se déroulent.</p>

        <form class="filters" method="GET" action="evenements.php">
            <select name="type" aria-label="Type d'événement">
                <option value="">Tous les types</option>
                <?php foreach (labels()['evenement_type'] as $cle => $texte): ?>
                    <option value="<?= e($cle) ?>" <?= $type === $cle ? 'selected' : '' ?>><?= e($texte) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="search" name="q" maxlength="120" value="<?= e($recherche) ?>" placeholder="Titre, représentant ou lieu" aria-label="Rechercher">
            <button class="btn btn-secondary" type="submit">Filtrer</button>
            <a class="btn" href="evenements.php">Réinitialiser</a>
        </form>

        <?php if ($erreur): ?>
            <p role="alert">Les événements sont momentanément indisponibles.</p>
        <?php elseif (!$evenements): ?>
            <p>Aucun événement à venir ne correspond à votre recherche.</p>
        <?php endif; ?>

        <div class="grid">
            <?php foreach ($evenements as $ev): ?>
                <article class="card need-card">
                    <?php if ($ev['local_photo']): ?>
                        <img class="evenement-photo" src="<?= e(url('uploads/locaux/' . $ev['local_photo'])) ?>" alt="Photo du local <?= e($ev['local_name']) ?>">
                    <?php else: ?>
                        <div class="evenement-photo evenement-photo-vide" aria-hidden="true">&#127970;</div>
                    <?php endif; ?>
                    <span class="badge"><?= e(labels()['evenement_type'][$ev['type']] ?? $ev['type']) ?></span>
                    <h3><?= e($ev['title']) ?></h3>
                    <p class="muted">Du <?= e(date('d/m/Y H:i', strtotime($ev['start_date']))) ?><br>au <?= e(date('d/m/Y H:i', strtotime($ev['end_date']))) ?></p>
                    <p><strong><?= e($ev['local_name']) ?></strong><br><span class="muted"><?= e($ev['local_address']) ?> · <?= (int) $ev['local_capacity'] ?> places</span></p>
                    <p><?= badge('local', $ev['local_status']) ?> <span class="muted">Représentant : <?= e($ev['representative']) ?></span></p>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
</main>
<?php
require __DIR__ . '/partials/footer.php';
require __DIR__ . '/partials/scripts.php';
