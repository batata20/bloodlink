<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/ContractC.php';

AuthC::requireRole('admin');

$ctrl = new ContractC();
$lignes = $ctrl->listeContracts();

$titre = 'Contrats | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
?>
<?= pullFlash() ?>
<section class="card" data-table>
    <div class="toolbar">
        <input type="search" class="t-search" placeholder="Rechercher…" aria-label="Rechercher">
        <a class="btn btn-primary" href="ajouter_contrat.php">+ Ajouter</a>
    </div>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th data-sort>Référence</th><th data-sort>Sponsor</th><th data-sort>Fin</th><th data-sort>Montant (DT)</th><th data-sort>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lignes as $ligne): ?>
                <tr>
                    <td><?= e(mb_strimwidth((string) ($ligne['reference'] ?? ''), 0, 70, '…')) ?></td>
                    <td><?= e(mb_strimwidth((string) ($ligne['sponsor'] ?? ''), 0, 70, '…')) ?></td>
                    <td><?= e(dateFr($ligne['end_date'] ?? null)) ?></td>
                    <td><?= e(number_format((float) ($ligne['amount'] ?? 0), 2, ',', ' ')) ?> DT</td>
                    <td><?= badge('contract', $ligne['status'] ?? null) ?></td>
                    <td class="actions">
                        <a class="btn btn-sm" href="modifier_contrat.php?id=<?= (int) $ligne['id'] ?>">Modifier</a>
                        <form class="inline-form" method="POST" action="supprimer_contrat.php" data-confirm="Supprimer cet élément ?">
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
