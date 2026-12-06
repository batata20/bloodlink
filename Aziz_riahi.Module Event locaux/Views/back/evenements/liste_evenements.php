<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/EvenementC.php';

AuthC::requireRole('admin');

$ctrl = new EvenementC();
$lignes = $ctrl->listeEvenements();

$titre = 'Événements | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
?>
<?= pullFlash() ?>
<section class="card" data-table>
    <div class="toolbar">
        <input type="search" class="t-search" placeholder="Rechercher…" aria-label="Rechercher">
        <a class="btn" href="<?= e(front('evenements.php')) ?>">Voir le Front Office</a>
        <a class="btn" href="<?= e(back('locaux/liste_locaux.php')) ?>">Gérer les locaux</a>
        <a class="btn btn-primary" href="ajouter_evenement.php">+ Ajouter</a>
    </div>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th data-sort>Titre</th><th data-sort>Type</th><th>Début</th><th>Fin</th>
                    <th data-sort>Représentant</th><th data-sort>Local</th><th>Statut du local</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lignes as $ligne): ?>
                <tr>
                    <td><?= e(mb_strimwidth((string) $ligne['title'], 0, 60, '…')) ?></td>
                    <td><?= e(labels()['evenement_type'][$ligne['type']] ?? $ligne['type']) ?></td>
                    <td><?= e(date('d/m/Y H:i', strtotime($ligne['start_date']))) ?></td>
                    <td><?= e(date('d/m/Y H:i', strtotime($ligne['end_date']))) ?></td>
                    <td><?= e(mb_strimwidth((string) $ligne['representative'], 0, 40, '…')) ?></td>
                    <td><?= e(mb_strimwidth((string) $ligne['local_name'], 0, 40, '…')) ?></td>
                    <td><?= badge('local', $ligne['local_status']) ?></td>
                    <td class="actions">
                        <a class="btn btn-sm" href="modifier_evenement.php?id=<?= (int) $ligne['id'] ?>">Modifier</a>
                        <form class="inline-form" method="POST" action="supprimer_evenement.php" data-confirm="Supprimer cet événement ?">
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
