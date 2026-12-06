<?php
// Atelier jointure (Chapitre 7) : on choisit un adresse, on affiche ses centres.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/AdresseC.php';

AuthC::requireRole('admin');

$ctrl = new AdresseC();
$adresses = $ctrl->options(null, false);
$choisi = filter_input(INPUT_GET, 'adresse', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$adresse = $choisi ? $ctrl->getAdresse($choisi) : null;
$centres = $adresse ? $ctrl->afficherCentres($choisi) : [];

$titre = 'Centres par adresse | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
?>
<section class="card">
    <h2>Rechercher les centres d'une adresse</h2>
    <form class="filters" method="GET" action="centres_adresse.php" novalidate data-validate>
        <label class="sr-only" for="f_adresse">Adresse</label>
        <select id="f_adresse" name="adresse" required data-label="Adresse">
            <option value="">Choisir une adresse…</option>
            <?php foreach ($adresses as $g): ?>
            <option value="<?= (int) $g['id'] ?>" <?= $choisi === (int) $g['id'] ? 'selected' : '' ?>><?= e($g['label']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-primary" type="submit">Rechercher</button>
        <a class="btn" href="liste_adresses.php">Retour</a>
    </form>

    <?php if (isset($_GET['adresse']) && !$adresse): ?>
    <?= afficherErreurs(['Adresse introuvable. Choisissez une adresse dans la liste.']) ?>
    <?php elseif ($adresse): ?>
    <h2><?= e($adresse['name']) ?> : <?= count($centres) ?> centre(s)</h2>
    <?php if ($centres): ?>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Centre</th><th>Adresse</th><th>Téléphone</th><th>Capacité</th><th>Statut</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($centres as $c): ?>
                <tr>
                    <td><?= e($c['name']) ?></td>
                    <td><?= e($c['adresse']) ?></td>
                    <td><?= e($c['phone']) ?></td>
                    <td><?= (int) $c['capacity'] ?></td>
                    <td><?= badge('centre', $c['status']) ?></td>
                    <td><a class="btn btn-sm" href="../centres/modifier_centre.php?id=<?= (int) $c['id'] ?>">Modifier</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?><p class="muted">Aucun centre à cette adresse.</p><?php endif; ?>
    <?php endif; ?>
</section>
<?php require_once __DIR__ . '/../partials/fin.php'; ?>
