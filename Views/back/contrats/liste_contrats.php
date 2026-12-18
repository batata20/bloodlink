<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/ContractC.php';

AuthC::requireRole('admin');

$ctrl = new ContractC();
if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null) || ($_POST['action'] ?? '') !== 'expiration') {
        flash('error', 'Requête invalide.');
    } else {
        try {
            $n = $ctrl->actualiserContratsExpires();
            flash('ok', $n . ' contrat(s) expiré(s) actualisé(s).');
        } catch (PDOException $e) {
            error_log($e->getMessage());
            flash('error', 'Actualisation impossible.');
        }
    }
    redirect('Views/back/contrats/liste_contrats.php');
}
$lignes = $ctrl->listeContracts();
$actifs = 0; $expirationProche = 0; $totalActif = 0;
foreach ($lignes as $ligne) {
    if ($ligne['statut_effectif'] === 'active' && $ligne['start_date'] <= date('Y-m-d')) {
        ++$actifs;
        $totalActif += (float) $ligne['amount'];
        if ((int) $ligne['jours_restants'] <= 30) { ++$expirationProche; }
    }
}

$titre = 'Contrats | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
?>
<?= pullFlash() ?>
<section class="card">
    <h2>Suivi des partenariats</h2>
    <p>Contrats actifs : <strong><?= $actifs ?></strong> · Échéances sous 30 jours : <strong><?= $expirationProche ?></strong> · Montant contractuel actif : <strong><?= e(number_format($totalActif, 2, ',', ' ')) ?> DT</strong></p>
    <form method="POST" class="inline-form">
        <?= csrf_field() ?>
        <button class="btn" type="submit" name="action" value="expiration">Enregistrer les expirations</button>
    </form>
    <p class="muted">Le statut affiché et la visibilité publique tiennent automatiquement compte de la date de fin. Le bouton enregistre les expirations en base.</p>
</section>
<section class="card" data-table>
    <div class="toolbar">
        <input type="search" class="t-search" placeholder="Rechercher…" aria-label="Rechercher">
        <a class="btn btn-primary" href="ajouter_contrat.php">+ Ajouter</a>
    </div>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th data-sort>Référence</th><th data-sort>Sponsor</th><th data-sort>E-mail du sponsor</th><th data-sort>Fin</th><th data-sort>Montant (DT)</th><th data-sort>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lignes as $ligne): ?>
                <tr>
                    <td><?= e(mb_strimwidth((string) ($ligne['reference'] ?? ''), 0, 70, '…')) ?></td>
                    <td><a href="../sponsors/fiche_sponsor.php?id=<?= (int) $ligne['sponsor_id'] ?>"><?= e(mb_strimwidth((string) ($ligne['sponsor'] ?? ''), 0, 70, '…')) ?></a></td>
                    <td><?= e($ligne['sponsor_email'] ?? 'Non renseigné') ?></td>
                    <td><?= e(dateFr($ligne['end_date'] ?? null)) ?></td>
                    <td><?= e(number_format((float) ($ligne['amount'] ?? 0), 2, ',', ' ')) ?> DT</td>
                    <td><?= badge('contract', $ligne['statut_effectif']) ?>
                        <?php if ($ligne['statut_effectif'] === 'active' && (int) $ligne['jours_restants'] <= 30): ?>
                            <small>Échéance dans <?= (int) $ligne['jours_restants'] ?> j</small>
                        <?php endif; ?></td>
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
