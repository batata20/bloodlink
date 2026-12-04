<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/BloodRequestC.php';

AuthC::requireAuth();

$ctrl = new BloodRequestC();
$moi  = (int) $_SESSION['user_id'];
$id   = (int) ($_GET['id'] ?? 0);
$row  = $ctrl->getRequest($id, $moi); // uniquement SES demandes : sinon 404
if (!$row) {
    afficherErreur(404);
}

$erreurs = [];
$demande = BloodRequest::fromArray($row);

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $demande = BloodRequest::fromArray($_POST);
        $demande->setId($id);
        $demande->setUserId($moi);
        $erreurs = $ctrl->valider($demande);
        if (!$erreurs) {
            if ($ctrl->updateRequest($demande, $id, $moi)) {
                flash('ok', 'Demande modifiée.');
                redirect('Views/front/demandes.php');
            }
            $erreurs[] = "Impossible d'enregistrer la demande.";
        }
    }
}

$mode = 'modifier';
$val  = $demande->toArray();

$titre = 'Modifier ma demande | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <section class="wrap section narrow">
        <h1>Modifier ma demande</h1>
        <?php require __DIR__ . '/partials/form_demande.php'; ?>
    </section>
</main>
<?php
require_once __DIR__ . '/partials/footer.php';
require_once __DIR__ . '/partials/scripts.php';
