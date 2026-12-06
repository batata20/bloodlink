<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/ReclamationC.php';
require_once __DIR__ . '/../../../Controllers/ReponseC.php';

AuthC::requireRole('admin');

$reclamationId = (int) ($_GET['id'] ?? 0);
$rc = new ReclamationC();
$reclamation = $rc->getReclamation($reclamationId);
if (!$reclamation) {
    afficherErreur(404);
}
if ($reclamation['status'] === 'closed') {
    flash('error', 'Une réclamation clôturée ne peut pas recevoir de nouvelle réponse.');
    redirect('Views/back/reclamations/detail_reclamation.php?id=' . $reclamationId);
}

$ctrl = new ReponseC();
$reponse = new Reponse($reclamationId, (int) $_SESSION['user_id']);
$erreurs = [];
if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $reponse = Reponse::fromArray($_POST);
        $reponse->setReclamationId($reclamationId);
        $reponse->setAdminId((int) $_SESSION['user_id']);
        $erreurs = $ctrl->valider($reponse);
        if (!$erreurs) {
            if ($ctrl->ajouterReponse($reponse)) {
                flash('ok', 'La réponse a été publiée.');
                redirect('Views/back/reclamations/detail_reclamation.php?id=' . $reclamationId);
            }
            $erreurs[] = 'Publication impossible : la réclamation est clôturée ou a été modifiée.';
        }
    }
}

$val = $reponse->toArray();
$titre = 'Répondre à une réclamation | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
?>
<section class="card form-card">
    <p><a href="detail_reclamation.php?id=<?= $reclamationId ?>">← Retour à la réclamation</a></p>
    <h2><?= e($reclamation['subject']) ?></h2>
    <?= afficherErreurs($erreurs) ?>
    <form method="POST" novalidate data-validate>
        <?= csrf_field() ?>
        <label for="content">Votre réponse</label>
        <textarea id="content" name="content" rows="8" maxlength="2000" data-min-trimmed="1"
                  data-label="Réponse" data-counter="#compteur-reponse" required><?= e($val['content']) ?></textarea>
        <small id="compteur-reponse" class="muted">0 / 2000</small>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Publier la réponse</button>
            <a class="btn" href="detail_reclamation.php?id=<?= $reclamationId ?>">Annuler</a>
        </div>
    </form>
</section>
<?php require_once __DIR__ . '/../partials/fin.php'; ?>
