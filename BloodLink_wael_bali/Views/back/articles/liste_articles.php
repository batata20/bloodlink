<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/ArticleC.php';

AuthC::requireRole('admin');

$ctrl = new ArticleC();
$lignes = $ctrl->listeArticles();

$titre = 'Articles | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
?>
<?= pullFlash() ?>
<section class="card" data-table>
    <div class="toolbar">
        <input type="search" class="t-search" placeholder="Rechercher…" aria-label="Rechercher">
        <a class="btn btn-primary" href="ajouter_article.php">+ Ajouter</a>
    </div>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th data-sort>Titre</th><th data-sort>Catégorie</th><th data-sort>Auteur</th><th data-sort>Commentaires</th><th data-sort>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lignes as $ligne): ?>
                <?php $nb = (int) ($ligne['nb_commentaires'] ?? 0); ?>
                <tr>
                    <td><?= e(mb_strimwidth((string) ($ligne['title'] ?? ''), 0, 70, '…')) ?></td>
                    <td><?= e(mb_strimwidth((string) ($ligne['category'] ?? ''), 0, 70, '…')) ?></td>
                    <td><?= e(mb_strimwidth((string) ($ligne['author'] ?? '—'), 0, 70, '…')) ?></td>
                    <td><?= $nb ?></td>
                    <td><?= e(dateFr($ligne['created_at'] ?? null)) ?></td>
                    <td class="actions">
                        <a class="btn btn-sm" href="<?= e(front('article.php?id=' . (int) $ligne['id'])) ?>">Voir</a>
                        <a class="btn btn-sm" href="modifier_article.php?id=<?= (int) $ligne['id'] ?>">Modifier</a>
                        <form class="inline-form" method="POST" action="supprimer_article.php"
                              data-confirm="<?= e($nb > 0 ? 'Supprimer cet article et ses ' . $nb . ' commentaire(s) ?' : 'Supprimer cet article ?') ?>">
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
