<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/BloodRequestC.php';

AuthC::requireStaff();

$ctrl = new BloodRequestC();
$erreurs = [];
$demande = new BloodRequest();

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $demande = BloodRequest::fromArray($_POST);
        $demande->setUserId((int) $_SESSION['user_id']);
        $erreurs = $ctrl->valider($demande);
        if (!$erreurs) {
            if ($ctrl->addRequest($demande)) {
                flash('ok', 'Enregistrement effectué.');
                redirect('Views/back/demandes/liste_demandes.php');
            }
            $erreurs[] = "Enregistrement impossible.";
        }
    }
}

$mode = 'ajouter';
$val = $demande->toArray();
$titre = 'Ajouter une demande | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
require __DIR__ . '/_form_demande.php';
require_once __DIR__ . '/../partials/fin.php';
