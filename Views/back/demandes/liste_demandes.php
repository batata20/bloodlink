<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/BloodRequestC.php';

AuthC::requireStaff();

$ctrl = new BloodRequestC();
$lignes = $ctrl->listeRequests();

$titre = 'Demandes de sang | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
?>
<?= pullFlash() ?>
<section class="card" data-table>
    <div class="toolbar">
        <input type="search" class="t-search" placeholder="Rechercher…" aria-label="Rechercher">
        <a class="btn btn-primary" href="ajouter_demande.php">+ Ajouter</a>
    </div>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th data-sort>Sujet</th><th data-sort>Groupe</th><th data-sort>Quantité</th>
                    <th data-sort>Statut</th><th data-sort>Demandeur</th><th data-sort>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lignes as $ligne): ?>
                <tr>
                    <td title="<?= e($ligne['situation']) ?>"><?= e(mb_strimwidth((string) $ligne['subject'], 0, 60, '…')) ?></td>
                    <td><?= e($ligne['blood_group']) ?></td>
                    <td><?= (int) $ligne['quantity'] ?></td>
                    <td><?= badge('request', $ligne['status']) ?></td>
                    <td><?= e($ligne['demandeur']) ?></td>
                    <td><?= e(dateFr($ligne['created_at'])) ?></td>
                    <td class="actions">
                        <a class="btn btn-sm" href="modifier_demande.php?id=<?= (int) $ligne['id'] ?>">Modifier</a>
                        <form class="inline-form" method="POST" action="supprimer_demande.php" data-confirm="Supprimer cet élément ?">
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
