<?php
// Atelier jointure (Chapitre 7) : on choisit un gouvernorat, on affiche ses centres.
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/CentreC.php';

AuthC::requireRole('admin');

$ctrl = new GouvernoratC();
$gouvernorats = $ctrl->options();
$choisi = (int) ($_GET['gouvernorat'] ?? 0);
$gouvernorat = $choisi ? $ctrl->getGouvernorat($choisi) : null;
$centres = $gouvernorat ? $ctrl->afficherCentres($choisi) : [];

$titre = 'Centres par gouvernorat | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
?>
<section class="card">
    <h2>Rechercher les centres d'un gouvernorat</h2>
    <form class="filters" method="GET" action="centres_gouvernorat.php" novalidate data-validate>
        <label class="sr-only" for="f_gouvernorat">Gouvernorat</label>
        <select id="f_gouvernorat" name="gouvernorat" required data-label="Gouvernorat">
            <option value="">Choisir un gouvernorat…</option>
            <?php foreach ($gouvernorats as $g): ?>
            <option value="<?= (int) $g['id'] ?>" <?= $choisi === (int) $g['id'] ? 'selected' : '' ?>><?= e($g['label']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-primary" type="submit">Rechercher</button>
        <a class="btn" href="liste_gouvernorats.php">Retour</a>
    </form>

    <?php if ($gouvernorat): ?>
    <h2><?= e($gouvernorat['name']) ?> : <?= count($centres) ?> centre(s)</h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Centre</th><th>Gouvernorat</th><th>Téléphone</th><th>Capacité</th><th>Statut</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($centres as $c): ?>
                <tr>
                    <td><?= e($c['name']) ?></td>
                    <td><?= e($c['gouvernorat']) ?></td>
                    <td><?= e($c['phone']) ?></td>
                    <td><?= (int) $c['capacity'] ?></td>
                    <td><?= badge('centre', $c['status']) ?></td>
                    <td><a class="btn btn-sm" href="../centres/modifier_centre.php?id=<?= (int) $c['id'] ?>">Modifier</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (!$centres): ?><p class="muted">Aucun centre dans ce gouvernorat.</p><?php endif; ?>
    <?php endif; ?>
</section>
<?php require_once __DIR__ . '/../partials/fin.php'; ?>
