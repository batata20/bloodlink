<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/BloodRequestC.php';

AuthC::requireStaff();

$ctrl = new BloodRequestC();
$id = (int) ($_GET['id'] ?? 0);
$row = $ctrl->getRequest($id);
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
        $erreurs = $ctrl->valider($demande);
        if (!$erreurs) {
            if ($ctrl->updateRequest($demande, $id)) {
                flash('ok', 'Modification enregistrée.');
                redirect('Views/back/demandes/liste_demandes.php');
            }
            $erreurs[] = "Enregistrement impossible.";
        }
    }
}

$mode = 'modifier';
$val = $demande->toArray();
$titre = 'Modifier une demande | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
require __DIR__ . '/_form_demande.php';
require_once __DIR__ . '/../partials/fin.php';
