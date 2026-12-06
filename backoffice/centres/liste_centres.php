<?php
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/CentreC.php';

AuthC::requireRole('admin');

$ctrl = new CentreC();
$villeId = filter_input(INPUT_GET, 'ville', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
$statut = filter_input(INPUT_GET, 'statut') ?: '';
$statut = array_key_exists($statut, labels()['centre']) ? $statut : null;
$q = trim((string) ($_GET['q'] ?? ''));
$q = mb_substr($q, 0, 80);

$lignes = $ctrl->listeCentres(null, $statut, $q, $villeId);
$villes = (new AdresseC())->optionsVilles(); // les 24 gouvernorats
$filtres = http_build_query(array_filter(['ville' => $villeId, 'statut' => $statut, 'q' => $q]));

$titre = 'Centres | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
?>
<?= pullFlash() ?>
<section class="card" data-table>
    <form class="filters" method="GET" action="liste_centres.php">
        <input class="t-search" type="search" name="q" value="<?= e($q) ?>" maxlength="80" placeholder="Rechercher un hôpital, centre ou adresse…" aria-label="Rechercher un hôpital, centre ou adresse">
        <select name="ville" aria-label="Gouvernorat">
            <option value="">Tous les gouvernorats</option>
            <?php foreach ($villes as $v): ?>
            <option value="<?= (int) $v['id'] ?>" <?= $villeId === (int) $v['id'] ? 'selected' : '' ?>><?= e($v['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="statut" aria-label="Statut">
            <option value="">Tous les statuts</option>
            <?php foreach (labels()['centre'] as $k => $texte): ?>
            <option value="<?= e($k) ?>" <?= $statut === $k ? 'selected' : '' ?>><?= e($texte) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn" type="submit">Filtrer</button>
        <a class="btn" href="export_centres.php<?= $filtres ? '?' . e($filtres) : '' ?>">Exporter (CSV)</a>
    </form>
    <div class="toolbar">
        <a class="btn btn-primary" href="ajouter_centre.php">+ Ajouter un centre</a>
    </div>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th data-sort>Nom</th><th data-sort>Adresse / Code postal</th><th data-sort>Téléphone</th>
                    <th data-sort>Capacité</th><th data-sort>Dossier</th><th data-sort>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lignes as $centreLigne): $manquants = CentreC::elementsManquants($centreLigne); ?>
                <tr>
                    <td><?= e(mb_strimwidth($centreLigne['name'], 0, 70, '…')) ?></td>
                    <td><?= e($centreLigne['address'] . ' (' . ($centreLigne['postal_code'] ?? '') . ')') ?></td>
                    <td><?= e($centreLigne['phone']) ?></td>
                    <td><?= (int) $centreLigne['capacity'] ?></td>
                    <td><?= $manquants ? '<small class="muted">Manque : ' . e(implode(', ', $manquants)) . '</small>' : 'Complet' ?></td>
                    <td><?= badge('centre', $centreLigne['status']) ?></td>
                    <td class="actions">
                        <?php require __DIR__ . '/_actions_statut.php'; ?>
                        <a class="btn btn-sm" href="modifier_centre.php?id=<?= (int) $centreLigne['id'] ?>">Modifier</a>
                        <form class="inline-form" method="POST" action="supprimer_centre.php" data-confirm="Supprimer ce centre ?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $centreLigne['id'] ?>">
                            <button class="btn btn-sm btn-danger" type="submit">Supprimer</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (!$lignes): ?><p class="muted">Aucun centre.</p><?php endif; ?>
    <div class="pager"></div>
</section>
<?php require_once __DIR__ . '/../partials/fin.php'; ?>
