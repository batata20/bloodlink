<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/LocalC.php';

AuthC::requireRole('admin');

$ctrl = new LocalC();
$lignes = $ctrl->listeLocaux();

$titre = 'Locaux | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
?>
<?= pullFlash() ?>
<section class="card" data-table>
    <div class="toolbar">
        <input type="search" class="t-search" placeholder="Rechercher…" aria-label="Rechercher">
        <a class="btn" href="<?= e(back('evenements/liste_evenements.php')) ?>">Voir les événements</a>
        <a class="btn btn-primary" href="ajouter_local.php">+ Ajouter</a>
    </div>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Photo</th><th data-sort>Nom</th><th data-sort>Adresse</th><th data-sort>Capacité</th>
                    <th data-sort>Statut</th><th data-sort>Événements</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lignes as $ligne): ?>
                <tr>
                    <td>
                        <?php if ($ligne['photo']): ?>
                            <img class="local-mini" src="<?= e(url('uploads/locaux/' . $ligne['photo'])) ?>" alt="Photo de <?= e($ligne['name']) ?>">
                        <?php else: ?>
                            <span class="local-mini local-mini-vide">&#127970;</span>
                        <?php endif; ?>
                    </td>
                    <td><?= e(mb_strimwidth((string) $ligne['name'], 0, 50, '…')) ?></td>
                    <td><?= e(mb_strimwidth((string) $ligne['address'], 0, 50, '…')) ?></td>
                    <td><?= (int) $ligne['capacity'] ?></td>
                    <td><?= badge('local', $ligne['status']) ?></td>
                    <td><?= (int) $ligne['nb_evenements'] ?></td>
                    <td class="actions">
                        <a class="btn btn-sm" href="modifier_local.php?id=<?= (int) $ligne['id'] ?>">Modifier</a>
                        <form class="inline-form" method="POST" action="supprimer_local.php" data-confirm="Supprimer ce local ? Un événement associé bloque la suppression.">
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
</section>
<?php require_once __DIR__ . '/../partials/fin.php'; ?>
