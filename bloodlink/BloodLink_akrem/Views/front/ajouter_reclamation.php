<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/ReclamationC.php';

AuthC::requireRole('user');

$ctrl = new ReclamationC();
$reclamation = new Reclamation((int) $_SESSION['user_id']);
$erreurs = [];

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $reclamation = Reclamation::fromArray($_POST);
        $reclamation->setUserId((int) $_SESSION['user_id']);
        $erreurs = $ctrl->valider($reclamation);
        if (!$erreurs) {
            if ($ctrl->addReclamation($reclamation)) {
                flash('ok', 'Votre réclamation a été déposée.');
                redirect('Views/front/reclamations.php');
            }
            $erreurs[] = "Impossible d'enregistrer votre réclamation.";
        }
    }
}

$val = $reclamation->toArray();
$titre = 'Déposer une réclamation | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <div class="wrap section narrow">
        <h1>Déposer une réclamation</h1>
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
            <p><button class="btn btn-primary" type="submit">Envoyer la réclamation</button></p>
        </form>
    </div>
</main>
<?php
require_once __DIR__ . '/partials/footer.php';
require_once __DIR__ . '/partials/scripts.php';
