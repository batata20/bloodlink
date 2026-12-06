<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/ReclamationC.php';
require_once __DIR__ . '/../../../Controllers/ReponseC.php';

AuthC::requireRole('admin');

$ctrl = new ReclamationC();
$id = (int) ($_GET['id'] ?? 0);
$erreurs = [];
if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } elseif (!in_array($_POST['status'] ?? '', ['open', 'answered', 'closed'], true)) {
        $erreurs[] = 'Statut invalide.';
    } elseif ($ctrl->updateStatus($id, $_POST['status'])) {
        flash('ok', 'Le statut de la réclamation a été modifié.');
        redirect('Views/back/reclamations/detail_reclamation.php?id=' . $id);
    } else {
        $erreurs[] = "Impossible de modifier le statut.";
    }
}

$lignes = $ctrl->reclamationAvecReponses($id);
if (!$lignes) {
    afficherErreur(404);
}
$reclamation = $lignes[0];
$titre = 'Détail d’une réclamation | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
?>
<?= pullFlash() ?>
<?= afficherErreurs($erreurs) ?>
<section class="card">
    <p><a href="liste_reclamations.php">← Toutes les réclamations</a></p>
    <h2><?= e($reclamation['subject']) ?></h2>
    <p><strong>Utilisateur :</strong> <?= e($reclamation['author']) ?> (<?= e($reclamation['author_email']) ?>)</p>
    <p><strong>Déposée le :</strong> <?= e(dateFr($reclamation['created_at'])) ?></p>
    <div class="contexte"><strong>Description</strong><p><?= nl2br(e($reclamation['description'])) ?></p></div>
    <form method="POST">
        <?= csrf_field() ?>
        <label for="status">Statut</label>
        <select id="status" name="status">
            <?php foreach (labels()['reclamation'] as $code => $libelle): ?>
                <option value="<?= e($code) ?>" <?= $reclamation['status'] === $code ? 'selected' : '' ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
        </select>
        <p><button class="btn btn-primary" type="submit">Enregistrer le statut</button></p>
    </form>
</section>

<section class="card">
    <div class="toolbar">
        <h2>Réponses</h2>
        <?php if ($reclamation['status'] !== 'closed'): ?>
            <a class="btn btn-primary" href="ajouter_reponse.php?id=<?= (int) $reclamation['id'] ?>">+ Ajouter une réponse</a>
        <?php endif; ?>
    </div>
    <?php $aUneReponse = false; ?>
    <?php foreach ($lignes as $ligne): ?>
        <?php if ($ligne['response_id'] !== null): $aUneReponse = true; ?>
            <article class="card">
                <p><?= nl2br(e($ligne['response_content'])) ?></p>
                <p class="muted">Par <?= e($ligne['admin_name']) ?> · <?= e(dateFr($ligne['response_created_at'])) ?></p>
                <div class="actions">
                    <a class="btn btn-sm" href="modifier_reponse.php?id=<?= (int) $ligne['response_id'] ?>">Modifier</a>
                    <form class="inline-form" method="POST" action="supprimer_reponse.php" data-confirm="Supprimer cette réponse ?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $ligne['response_id'] ?>">
                        <button class="btn btn-sm btn-danger" type="submit">Supprimer</button>
                    </form>
                </div>
            </article>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php if (!$aUneReponse): ?><p class="muted">Aucune réponse publiée.</p><?php endif; ?>
</section>

<section class="card">
    <h2>Supprimer la réclamation</h2>
    <p class="muted">Cette action supprimera également toutes ses réponses.</p>
    <form method="POST" action="supprimer_reclamation.php" data-confirm="Supprimer cette réclamation et toutes ses réponses ?">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $reclamation['id'] ?>">
        <button class="btn btn-danger" type="submit">Supprimer la réclamation</button>
    </form>
</section>
<?php require_once __DIR__ . '/../partials/fin.php'; ?>
