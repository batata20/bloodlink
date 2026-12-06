<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/SignalementC.php';

AuthC::requireRole('admin');

$ctrl = new SignalementC();
$lignes = $ctrl->listeSignales();

$titre = 'Signalements | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
?>
<?= pullFlash() ?>
<section class="card" data-table>
    <div class="toolbar">
        <input type="search" class="t-search" placeholder="Rechercher…" aria-label="Rechercher">
        <span class="muted"><?= count($lignes) ?> commentaire(s) signalé(s) en attente — masquage automatique à <?= (int) SignalementC::SEUIL_MASQUAGE ?> signalements</span>
    </div>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th data-sort>Signalements</th><th data-sort>Commentaire</th><th data-sort>Auteur</th>
                    <th data-sort>Article</th><th data-sort>Motifs</th><th data-sort>Statut</th><th data-sort>Dernier</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lignes as $ligne): ?>
                <?php
                    $motifs = array_map(
                        fn($m) => SignalementC::MOTIFS[$m] ?? $m,
                        array_filter(explode(',', (string) ($ligne['motifs'] ?? '')))
                    );
                ?>
                <tr>
                    <td><strong><?= (int) $ligne['nb_signalements'] ?></strong></td>
                    <td><?= e(mb_strimwidth((string) $ligne['content'], 0, 70, '…')) ?></td>
                    <td><?= e((string) $ligne['author']) ?></td>
                    <td><?= e(mb_strimwidth((string) $ligne['article'], 0, 40, '…')) ?></td>
                    <td><?= e(implode(', ', $motifs)) ?></td>
                    <td><?= badge('comment', $ligne['status'] ?? null) ?></td>
                    <td><?= e(dateFr($ligne['dernier_signalement'] ?? null)) ?></td>
                    <td class="actions">
                        <a class="btn btn-sm" href="detail_signalement.php?id=<?= (int) $ligne['id'] ?>">Détail</a>
                        <form class="inline-form" method="POST" action="traiter_signalement.php" data-confirm="Conserver ce commentaire (il redevient visible) ?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $ligne['id'] ?>">
                            <input type="hidden" name="decision" value="conserver">
                            <button class="btn btn-sm" type="submit">Conserver</button>
                        </form>
                        <form class="inline-form" method="POST" action="traiter_signalement.php" data-confirm="Masquer ce commentaire ?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $ligne['id'] ?>">
                            <input type="hidden" name="decision" value="masquer">
                            <button class="btn btn-sm btn-danger" type="submit">Masquer</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (!$lignes): ?><p class="muted">Aucun signalement en attente.</p><?php endif; ?>
    <div class="pager"></div>
</section>
<?php require_once __DIR__ . '/../partials/fin.php'; ?>
