<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/DonationC.php';

AuthC::requireAuth();

$ctrl    = new DonationC();
$erreurs = [];
$don     = new Donation();

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $don = Donation::fromArray($_POST);
        $don->setUserId((int) $_SESSION['user_id']);
        $erreurs = $ctrl->valider($don);
        if (!$erreurs) {
            if ($ctrl->addDonation($don)) {
                flash('ok', 'Merci ! Votre don a été enregistré.');
                redirect('Views/front/dons.php');
            }
            $erreurs[] = "Impossible d'enregistrer le don.";
        }
    }
}

$val = $don->toArray();

$titre = 'Proposer un don | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <section class="wrap section narrow">
        <h1>Faire un don</h1>
        <?php require __DIR__ . '/partials/form_don.php'; ?>
    </section>
</main>
<?php
require_once __DIR__ . '/partials/footer.php';
require_once __DIR__ . '/partials/scripts.php';
