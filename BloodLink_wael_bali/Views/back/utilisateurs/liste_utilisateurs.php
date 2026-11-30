<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/UserC.php';

AuthC::requireRole('admin');

$ctrl = new UserC();

// Filtres (GET) : rôle et statut. Les valeurs inconnues sont ignorées par le contrôleur.
$filtreRole   = (string) ($_GET['role'] ?? '');
$filtreStatut = (string) ($_GET['statut'] ?? '');
$lignes = $ctrl->listeUsers(['role' => $filtreRole, 'statut' => $filtreStatut]);

$titre = 'Comptes utilisateurs | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
?>
<?= pullFlash() ?>
<section class="card" data-table>
    <div class="toolbar">
        <input type="search" class="t-search" placeholder="Rechercher…" aria-label="Rechercher">
        <form class="filters" method="GET" action="liste_utilisateurs.php">
            <label class="sr-only" for="filtre_role">Rôle</label>
            <select id="filtre_role" name="role">
                <option value="">Tous les rôles</option>
                <?php foreach (labels()['role'] as $k => $texte): ?>
                <option value="<?= e($k) ?>" <?= $filtreRole === (string) $k ? 'selected' : '' ?>><?= e($texte) ?></option>
                <?php endforeach; ?>
            </select>
            <label class="sr-only" for="filtre_statut">Statut</label>
            <select id="filtre_statut" name="statut">
                <option value="">Tous les statuts</option>
                <option value="1" <?= $filtreStatut === '1' ? 'selected' : '' ?>>Actifs</option>
                <option value="0" <?= $filtreStatut === '0' ? 'selected' : '' ?>>Bannis</option>
            </select>
            <button class="btn" type="submit">Filtrer</button>
            <?php if ($filtreRole !== '' || $filtreStatut !== ''): ?>
                <a class="btn" href="liste_utilisateurs.php">Réinitialiser</a>
            <?php endif; ?>
        </form>
        <a class="btn btn-primary" href="ajouter_utilisateur.php">+ Ajouter</a>
    </div>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th data-sort>ID</th><th data-sort>Utilisateur</th><th data-sort>E-mail</th><th data-sort>Rôle</th><th data-sort>Statut</th><th data-sort>Centre</th><th data-sort>Créé le</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lignes as $ligne): ?>
                <?php $actif = (int) ($ligne['is_active'] ?? 1) === 1; $moi = (int) $ligne['id'] === (int) $_SESSION['user_id']; ?>
                <tr>
                    <td><?= (int) ($ligne['id'] ?? 0) ?></td>
                    <td><?= e(mb_strimwidth((string) ($ligne['username'] ?? ''), 0, 70, '…')) ?></td>
                    <td><?= e(mb_strimwidth((string) ($ligne['email'] ?? ''), 0, 70, '…')) ?>
                        <?php if ($ligne['phone'] || $ligne['blood_group']): ?>
                        <br><small class="muted"><?= e(implode(' · ', array_filter([$ligne['phone'], $ligne['blood_group'] ? groupeSanguinTexte($ligne['blood_group']) : '']))) ?></small>
                        <?php endif; ?></td>
                    <td><?= badge('role', $ligne['role'] ?? null) ?></td>
                    <td><?= badge('account', $actif ? 'active' : 'disabled') ?></td>
                    <td><?= e(mb_strimwidth((string) ($ligne['centre'] ?? ''), 0, 70, '…')) ?></td>
                    <td><?= e(dateFr($ligne['created_at'] ?? null)) ?></td>
                    <td class="actions">
                        <a class="btn btn-sm" href="modifier_utilisateur.php?id=<?= (int) $ligne['id'] ?>">Modifier</a>
                        <?php if (!$moi): ?>
                        <?php require __DIR__ . '/_action_bannir.php'; require __DIR__ . '/_action_supprimer.php'; ?>
                        <?php endif; ?>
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
