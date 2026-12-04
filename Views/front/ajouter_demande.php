<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/BloodRequestC.php';

AuthC::requireAuth();

$ctrl    = new BloodRequestC();
$erreurs = [];
$demande = new BloodRequest();

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $demande = BloodRequest::fromArray($_POST);
        $demande->setUserId((int) $_SESSION['user_id']);
        $demande->setStatus('pending'); // une nouvelle demande est toujours « En attente »
        $erreurs = $ctrl->valider($demande);
        if (!$erreurs) {
            if ($ctrl->addRequest($demande)) {
                flash('ok', 'Votre demande a été publiée.');
                redirect('Views/front/demandes.php');
            }
            $erreurs[] = "Impossible d'enregistrer la demande.";
        }
    }
}

$mode = 'ajouter';
$val  = $demande->toArray();

$titre = 'Nouvelle demande de sang | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <section class="wrap section narrow">
        <h1>Nouvelle demande de sang</h1>
        <?php require __DIR__ . '/partials/form_demande.php'; ?>
    </section>
</main>
<?php
require_once __DIR__ . '/partials/footer.php';
require_once __DIR__ . '/partials/scripts.php';
