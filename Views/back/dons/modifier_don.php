<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/DonationC.php';

AuthC::requireRole('admin');

$ctrl = new DonationC();
$id = (int) ($_GET['id'] ?? 0);
$row = $ctrl->getDonation($id);
if (!$row) {
    afficherErreur(404);
}

$erreurs = [];
$don = Donation::fromArray($row);

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $don = Donation::fromArray($_POST);
        $don->setId($id);
        $erreurs = $ctrl->valider($don);
        if (!$erreurs) {
            if ($ctrl->updateDonation($don, $id)) {
                flash('ok', 'Modification enregistrée.');
                redirect('Views/back/dons/liste_dons.php');
            }
            $erreurs[] = "Enregistrement impossible.";
        }
    }
}

$val = $don->toArray();
$titre = 'Modifier un don | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
require __DIR__ . '/_form_don.php';
require_once __DIR__ . '/../partials/fin.php';
