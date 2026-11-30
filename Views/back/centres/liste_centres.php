<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/CentreC.php';

AuthC::requireRole('admin');

$ctrl = new CentreC();
$gov = (int) ($_GET['gouvernorat'] ?? 0) ?: null;
$statut = (string) ($_GET['statut'] ?? '');
$statut = array_key_exists($statut, labels()['centre']) ? $statut : null;

$lignes = $ctrl->listeCentres($gov, $statut);
$gouvernorats = (new GouvernoratC())->options();
$filtres = http_build_query(array_filter(['gouvernorat' => $gov, 'statut' => $statut]));

$titre = 'Centres | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
?>
<?= pullFlash() ?>
<section class="card" data-table>
    <form class="filters" method="GET" action="liste_centres.php">
        <select name="gouvernorat" aria-label="Gouvernorat">
            <option value="">Tous les gouvernorats</option>
            <?php foreach ($gouvernorats as $g): ?>
            <option value="<?= (int) $g['id'] ?>" <?= $gov === (int) $g['id'] ? 'selected' : '' ?>><?= e($g['label']) ?></option>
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
        <input type="search" class="t-search" placeholder="Rechercher…" aria-label="Rechercher">
        <a class="btn btn-primary" href="ajouter_centre.php">+ Ajouter</a>
    </div>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th data-sort>Nom</th><th data-sort>Gouvernorat</th><th data-sort>Téléphone</th>
                    <th data-sort>Capacité</th><th data-sort>Dossier</th><th data-sort>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lignes as $centreLigne): $manquants = CentreC::elementsManquants($centreLigne); ?>
                <tr>
                    <td><?= e(mb_strimwidth($centreLigne['name'], 0, 70, '…')) ?></td>
                    <td><?= e($centreLigne['gouvernorat']) ?></td>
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
