<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/CentreC.php';

$cc = new CentreC();
$centre = $cc->getCentre((int) ($_GET['id'] ?? 0));
// Un centre en attente ou suspendu n'est jamais visible du public.
if (!$centre || $centre['status'] !== 'validated') {
    afficherErreur(404);
}
$gouvernorat = (new GouvernoratC())->getGouvernorat($centre['gouvernorat_id']);
$besoins = $cc->besoinsDuCentre($centre['id']);
$ouvert = CentreC::estDansLesHoraires($centre);
$carte = $centre['latitude'] !== null && $centre['longitude'] !== null
    ? 'https://www.openstreetmap.org/?mlat=' . urlencode($centre['latitude']) . '&mlon=' . urlencode($centre['longitude']) . '#map=16/' . urlencode($centre['latitude']) . '/' . urlencode($centre['longitude'])
    : 'https://www.openstreetmap.org/search?query=' . urlencode($centre['name'] . ' ' . $centre['address']);

$titre = $centre['name'] . ' | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <section class="wrap section narrow">
        <p><a href="<?= e(front('centres.php')) ?>">&larr; Tous les centres</a></p>
        <h1><?= e($centre['name']) ?></h1>
        <article class="card">
            <p><strong>Gouvernorat :</strong> <?= e($gouvernorat['name'] ?? '') ?></p>
            <p><strong>Adresse :</strong> <?= e($centre['address']) ?></p>
            <p><strong>Téléphone :</strong> <?= e($centre['phone']) ?></p>
            <?php if ($centre['email']): ?><p><strong>E-mail :</strong> <?= e($centre['email']) ?></p><?php endif; ?>
            <p><strong>Horaires :</strong> <?= e(substr($centre['opening_time'], 0, 5)) ?> – <?= e(substr($centre['closing_time'], 0, 5)) ?>
                <span class="badge <?= $ouvert ? 'badge-validated' : 'badge-suspended' ?>"><?= $ouvert ? 'Ouvert à cette heure' : 'Fermé à cette heure' ?></span></p>
            <p><strong>Capacité :</strong> <?= (int) $centre['capacity'] ?> donneurs par jour</p>
            <p><a href="<?= e($carte) ?>" target="_blank" rel="noopener noreferrer">Voir sur la carte</a></p>
            <?php if (is_file(__DIR__ . '/reserver.php')): ?>
            <a class="btn btn-primary" href="<?= e(front('reserver.php?centre=' . (int) $centre['id'])) ?>">Réserver un don</a>
            <?php endif; ?>
        </article>

        <h2>Besoins en sang de ce centre</h2>
        <?php if ($besoins): ?>
        <div class="table-scroll">
            <table>
                <thead><tr><th>Groupe</th><th>Poches</th><th>Urgence</th></tr></thead>
                <tbody>
                    <?php foreach ($besoins as $b): ?>
                    <tr><td><?= e($b['blood_group']) ?></td><td><?= (int) $b['quantity'] ?></td><td><?= badge('urgency', $b['urgency']) ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <p class="muted">Aucun besoin publié pour le moment.</p>
        <?php endif; ?>
    </section>
</main>
<?php
require_once __DIR__ . '/partials/footer.php';
require_once __DIR__ . '/partials/scripts.php';
