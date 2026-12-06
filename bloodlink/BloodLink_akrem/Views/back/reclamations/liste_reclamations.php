<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/ReclamationC.php';

AuthC::requireRole('admin');

$lignes = (new ReclamationC())->listeReclamations();
$titre = 'Réclamations | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
?>
<?= pullFlash() ?>
<section class="card" data-table>
    <div class="toolbar">
        <input type="search" class="t-search" placeholder="Rechercher…" aria-label="Rechercher">
    </div>
    <div class="table-scroll">
        <table>
            <thead><tr><th data-sort>Sujet</th><th data-sort>Utilisateur</th><th data-sort>Date</th><th data-sort>Statut</th><th>Réponses</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($lignes as $ligne): ?>
                <tr>
                    <td><?= e(mb_strimwidth($ligne['subject'], 0, 70, '…')) ?></td>
                    <td><?= e($ligne['author']) ?></td>
                    <td><?= e(dateFr($ligne['created_at'])) ?></td>
                    <td><?= badge('reclamation', $ligne['status']) ?></td>
                    <td><?= (int) $ligne['nombre_reponses'] ?></td>
                    <td class="actions"><a class="btn btn-sm" href="detail_reclamation.php?id=<?= (int) $ligne['id'] ?>">Consulter</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (!$lignes): ?><p class="muted">Aucune réclamation.</p><?php endif; ?>
    <div class="pager"></div>
</section>
<?php require_once __DIR__ . '/../partials/fin.php'; ?>
