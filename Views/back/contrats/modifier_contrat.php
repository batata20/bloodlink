<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/ContractC.php';
require_once __DIR__ . '/../../../Controllers/SponsorC.php';

AuthC::requireRole('admin');

$ctrl = new ContractC();
$id = (int) ($_GET['id'] ?? 0);
$row = $ctrl->getContract($id);
if (!$row) {
    afficherErreur(404);
}

$erreurs = [];
$contrat = Contract::fromArray($row);
if ($contrat->getStatus() === 'active' && $contrat->getEndDate() < date('Y-m-d')) {
    $contrat->setStatus('expired');
}

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $contrat = Contract::fromArray($_POST);
        $contrat->setId($id);
        $erreurs = $ctrl->valider($contrat);
        if (!$erreurs) {
            if ($ctrl->updateContract($contrat, $id)) {
                flash('ok', 'Modification enregistrée.');
                redirect('Views/back/contrats/liste_contrats.php');
            }
            $erreurs[] = "Enregistrement impossible : référence déjà utilisée, ou ce sponsor a déjà un contrat.";
        }
    }
}

$mode = 'modifier';
$val = $contrat->toArray();
$options = [
    'sponsor_id' => $ctrl->sponsorsDisponibles($id),
];
$titre = 'Modifier un contrat | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
require __DIR__ . '/_form_contrat.php';
require_once __DIR__ . '/../partials/fin.php';
