<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/ReponseC.php';

AuthC::requireRole('admin');

$ctrl = new ReponseC();
$id = (int) ($_GET['id'] ?? 0);
$row = $ctrl->getReponse($id);
if (!$row) {
    afficherErreur(404);
}
$reponse = Reponse::fromArray($row);
$erreurs = [];
if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $reponse = Reponse::fromArray($_POST);
        $reponse->setId($id);
        $reponse->setReclamationId((int) $row['reclamation_id']);
        $reponse->setAdminId((int) $row['admin_id']);
        $erreurs = $ctrl->valider($reponse);
        if (!$erreurs) {
            if ($ctrl->updateReponse($reponse, $id)) {
                flash('ok', 'La réponse a été modifiée.');
                redirect('Views/back/reclamations/detail_reclamation.php?id=' . (int) $row['reclamation_id']);
            }
            $erreurs[] = "Impossible d'enregistrer la réponse.";
        }
    }
}

$val = $reponse->toArray();
$titre = 'Modifier une réponse | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
?>
<section class="card form-card">
    <p><a href="detail_reclamation.php?id=<?= (int) $row['reclamation_id'] ?>">← Retour à la réclamation</a></p>
    <h2>Modifier la réponse</h2>
    <?= afficherErreurs($erreurs) ?>
    <form method="POST" novalidate data-validate>
        <?= csrf_field() ?>
        <label for="content">Réponse</label>
        <textarea id="content" name="content" rows="8" maxlength="2000" data-min-trimmed="1"
                  data-label="Réponse" data-counter="#compteur-reponse" required><?= e($val['content']) ?></textarea>
        <small id="compteur-reponse" class="muted">0 / 2000</small>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Enregistrer</button>
            <a class="btn" href="detail_reclamation.php?id=<?= (int) $row['reclamation_id'] ?>">Annuler</a>
        </div>
    </form>
</section>
<?php require_once __DIR__ . '/../partials/fin.php'; ?>
