<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/ContractC.php';
require_once __DIR__ . '/../../../Controllers/SponsorC.php';

AuthC::requireRole('admin');

$ctrl = new ContractC();
$erreurs = [];
$contrat = new Contract();

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $contrat = Contract::fromArray($_POST);
        $contrat->setId(null);
        $erreurs = $ctrl->valider($contrat);
        if (!$erreurs) {
            if ($ctrl->addContract($contrat)) {
                flash('ok', 'Enregistrement effectué.');
                redirect('Views/back/contrats/liste_contrats.php');
            }
            $erreurs[] = "Enregistrement impossible : référence déjà utilisée, ou ce sponsor a déjà un contrat.";
        }
    }
}

$mode = 'ajouter';
$val = $contrat->toArray();
$options = [
    'sponsor_id' => $ctrl->sponsorsDisponibles(0),
];
$titre = 'Ajouter un contrat | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
require __DIR__ . '/_form_contrat.php';
require_once __DIR__ . '/../partials/fin.php';
