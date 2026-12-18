<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/SponsorC.php';

AuthC::requireRole('admin');

$ctrl = new SponsorC();
$lignes = $ctrl->listeSponsors();

$titre = 'Sponsors | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
?>
<link rel="stylesheet" href="<?= e(url('assets/css/module3-sponsors.css')) ?>">
<?= pullFlash() ?>
<?php if ($ctrl->getDerniereErreur()): ?>
    <?= afficherErreurs([$ctrl->getDerniereErreur()]) ?>
<?php endif; ?>
<section class="card" data-table>
    <div class="toolbar">
        <input type="search" class="t-search" placeholder="Rechercher…" aria-label="Rechercher">
        <a class="btn" href="<?= e(front('partenaires.php')) ?>">Voir le Front Office</a>
        <a class="btn btn-primary" href="ajouter_sponsor.php">+ Ajouter</a>
    </div>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th data-sort>Nom</th><th data-sort>Secteur</th><th data-sort>E-mail</th><th data-sort>Téléphone</th><th data-sort>Contrat</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lignes as $ligne): ?>
                <tr>
                    <td>
                        <div class="bl-sponsor-identity">
                            <?php if (!empty($ligne['has_logo'])): ?>
                                <img class="bl-logo bl-logo-small" src="logo_sponsor.php?id=<?= (int) $ligne['id'] ?>" alt="">
                            <?php else: ?>
                                <span class="bl-logo bl-logo-small bl-logo-placeholder" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($ligne['name'], 0, 2))) ?></span>
                            <?php endif; ?>
                            <a href="fiche_sponsor.php?id=<?= (int) $ligne['id'] ?>"><?= e(mb_strimwidth((string) ($ligne['name'] ?? ''), 0, 70, '…')) ?></a>
                        </div>
                    </td>
                    <td><?= e($ligne['sector'] ?: '—') ?></td>
                    <td><?= e(mb_strimwidth((string) ($ligne['email'] ?? ''), 0, 70, '…')) ?></td>
                    <td><?= e(mb_strimwidth((string) ($ligne['phone'] ?? ''), 0, 70, '…')) ?></td>
                    <td><?= e(mb_strimwidth((string) ($ligne['contrat'] ?? ''), 0, 70, '…')) ?></td>
                    <td class="actions">
                        <a class="btn btn-sm" href="fiche_sponsor.php?id=<?= (int) $ligne['id'] ?>">Voir la fiche</a>
                        <a class="btn btn-sm" href="modifier_sponsor.php?id=<?= (int) $ligne['id'] ?>">Modifier</a>
                        <form class="inline-form" method="POST" action="supprimer_sponsor.php" data-confirm="Supprimer ce sponsor ? Un contrat associé bloque la suppression.">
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
