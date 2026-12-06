<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/DonationC.php';

AuthC::requireRole('admin');

$ctrl = new DonationC();
$lignes = $ctrl->listeDonations();

$titre = 'Dons | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
?>
<?= pullFlash() ?>
<section class="card" data-table>
    <div class="toolbar">
        <input type="search" class="t-search" placeholder="Rechercher…" aria-label="Rechercher">
    </div>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th data-sort>Donneur</th><th data-sort>Type</th><th data-sort>Détail</th>
                    <th data-sort>Demande</th><th>Description</th><th data-sort>Visibilité</th><th data-sort>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lignes as $ligne): ?>
                <tr>
                    <td><?= e($ligne['donneur']) ?></td>
                    <td><span class="badge badge-kind-<?= e($ligne['kind']) ?>"><?= e(labels()['donation_kind'][$ligne['kind']] ?? $ligne['kind']) ?></span></td>
                    <td><?= $ligne['kind'] === 'money'
                        ? e(number_format((float) $ligne['amount'], 2, ',', ' ')) . ' DT'
                        : e($ligne['blood_group']) . ' · ' . (int) $ligne['quantity'] . ' poche(s)' ?></td>
                    <td><?= $ligne['request_id'] ? '#' . (int) $ligne['request_id'] . ' ' . e($ligne['demande_sujet']) : '—' ?></td>
                    <td><?= e(mb_strimwidth((string) $ligne['description'], 0, 60, '…')) ?></td>
                    <td><?= badge('visibility', $ligne['visibility']) ?></td>
                    <td><?= e(dateFr($ligne['created_at'])) ?></td>
                    <td class="actions">
                        <a class="btn btn-sm" href="modifier_don.php?id=<?= (int) $ligne['id'] ?>">Modifier</a>
                        <form class="inline-form" method="POST" action="supprimer_don.php" data-confirm="Supprimer cet élément ?">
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
