<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/ReclamationC.php';

AuthC::requireRole('user');

$ctrl = new ReclamationC();
$id = (int) ($_GET['id'] ?? 0);
$userId = (int) $_SESSION['user_id'];
$row = $ctrl->getReclamationPourUtilisateur($id, $userId);
if (!$row) {
    afficherErreur(404);
}
$lignes = $ctrl->reclamationAvecReponses($id, $userId);
if (!$lignes) {
    afficherErreur(500);
}
if ($row['status'] !== 'open' || (int) $lignes[0]['nombre_reponses'] > 0) {
    flash('error', 'Cette réclamation ne peut plus être modifiée.');
    redirect('Views/front/reclamations.php');
}

$reclamation = Reclamation::fromArray($row);
$erreurs = [];
if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $reclamation = Reclamation::fromArray($_POST);
        $reclamation->setUserId($userId);
        $erreurs = $ctrl->valider($reclamation);
        if (!$erreurs) {
            if ($ctrl->updateReclamationUtilisateur($reclamation, $id, $userId)) {
                flash('ok', 'Votre réclamation a été modifiée.');
                redirect('Views/front/detail_reclamation.php?id=' . $id);
            }
            $erreurs[] = 'Modification impossible : la réclamation a peut-être déjà été prise en charge.';
        }
    }
}

$val = $reclamation->toArray();
$titre = 'Modifier ma réclamation | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <div class="wrap section narrow">
        <h1>Modifier ma réclamation</h1>
        <?= afficherErreurs($erreurs) ?>
        <form method="POST" novalidate data-validate>
            <?= csrf_field() ?>
            <label for="subject">Sujet</label>
            <input id="subject" name="subject" type="text" minlength="5" maxlength="100" data-min-trimmed="5"
                   data-label="Sujet" value="<?= e($val['subject']) ?>" required>
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="8" minlength="10" maxlength="2000"
                      data-min-trimmed="10" data-label="Description" data-counter="#compteur-description"
                      required><?= e($val['description']) ?></textarea>
            <small id="compteur-description" class="muted">0 / 2000</small>
            <p><button class="btn btn-primary" type="submit">Enregistrer</button>
                <a class="btn btn-secondary" href="<?= e(front('detail_reclamation.php')) ?>?id=<?= $id ?>">Annuler</a></p>
        </form>
    </div>
</main>
<?php
require_once __DIR__ . '/partials/footer.php';
require_once __DIR__ . '/partials/scripts.php';
