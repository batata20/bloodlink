<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/DonationC.php';

AuthC::requireAuth();

$ctrl = new DonationC();
$moi  = (int) $_SESSION['user_id'];
$id   = (int) ($_GET['id'] ?? 0);
$row  = $ctrl->getDonation($id, $moi); // uniquement SES dons : sinon 404
if (!$row) {
    afficherErreur(404);
}

$erreurs = [];
$don     = Donation::fromArray($row);

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $don = Donation::fromArray($_POST);
        $don->setId($id);
        $don->setUserId($moi);
        $erreurs = $ctrl->valider($don);
        if (!$erreurs) {
            if ($ctrl->updateDonation($don, $id, $moi)) {
                flash('ok', 'Don modifié.');
                redirect('Views/front/dons.php');
            }
            $erreurs[] = "Impossible d'enregistrer le don.";
        }
    }
}

$val = $don->toArray();

$titre = 'Modifier mon don | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <section class="wrap section narrow">
        <h1>Modifier mon don</h1>
        <?php require __DIR__ . '/partials/form_don.php'; ?>
    </section>
</main>
<?php
require_once __DIR__ . '/partials/footer.php';
require_once __DIR__ . '/partials/scripts.php';
