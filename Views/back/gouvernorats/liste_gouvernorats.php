<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/GouvernoratC.php';

AuthC::requireRole('admin');

$ctrl = new GouvernoratC();
$lignes = $ctrl->listeGouvernorats();
// couverture indexée par identifiant de gouvernorat
$couverture = array_column($ctrl->tableauCouverture(), null, 'id');
$resume = array_count_values(array_column($couverture, 'tension'));

$titre = 'Gouvernorats | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
?>
<?= pullFlash() ?>
<section class="stats-grid">
    <?php foreach (labels()['tension'] as $cle => $texte): ?>
    <div class="stat-card">
        <div class="label"><?= e($texte) ?></div>
        <div class="value"><?= (int) ($resume[$cle] ?? 0) ?></div>
    </div>
    <?php endforeach; ?>
</section>

<section class="card" data-table>
    <div class="toolbar">
        <input type="search" class="t-search" placeholder="Rechercher…" aria-label="Rechercher">
        <div>
            <a class="btn" href="centres_gouvernorat.php">Centres par gouvernorat</a>
            <a class="btn btn-primary" href="ajouter_gouvernorat.php">+ Ajouter</a>
        </div>
    </div>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th data-sort>Nom</th><th data-sort>Code</th><th data-sort>Région</th><th data-sort>Centres</th>
                    <th data-sort>Capacité / jour</th><th data-sort>Poches demandées</th><th data-sort>Tension</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lignes as $ligne): $c = $couverture[$ligne['id']] ?? null; ?>
                <tr>
                    <td><?= e($ligne['name']) ?></td>
                    <td><?= e($ligne['code']) ?></td>
                    <td><?= e(labels()['region'][$ligne['region']] ?? '—') ?></td>
                    <td><?= (int) $ligne['nb_centres'] ?></td>
                    <td><?= (int) ($c['capacite'] ?? 0) ?></td>
                    <td><?= (int) ($c['poches'] ?? 0) ?></td>
                    <td><?= $c ? badge('tension', $c['tension']) : '—' ?></td>
                    <td class="actions">
                        <a class="btn btn-sm" href="centres_gouvernorat.php?gouvernorat=<?= (int) $ligne['id'] ?>">Voir les centres</a>
                        <a class="btn btn-sm" href="modifier_gouvernorat.php?id=<?= (int) $ligne['id'] ?>">Modifier</a>
                        <form class="inline-form" method="POST" action="supprimer_gouvernorat.php" data-confirm="Supprimer ce gouvernorat ?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $ligne['id'] ?>">
                            <button class="btn btn-sm btn-danger" type="submit">Supprimer</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (!$lignes): ?><p class="muted">Aucun élément.</p><?php endif; ?>
    <div class="pager"></div>
    <p class="muted">Tension = poches demandées / capacité d'accueil par jour des centres validés.
        Critique : besoin urgent et ratio ≥ 1. Tendu : l'un des deux.</p>
</section>
<?php require_once __DIR__ . '/../partials/fin.php'; ?>
