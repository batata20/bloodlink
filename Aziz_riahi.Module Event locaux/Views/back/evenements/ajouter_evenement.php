<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/EvenementC.php';
require_once __DIR__ . '/../../../Controllers/LocalC.php';

AuthC::requireRole('admin');

$ctrl = new EvenementC();
$erreurs = [];
$evenement = new Evenement();

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $evenement = Evenement::fromArray($_POST);
        $evenement->setId(null);
        $erreurs = $ctrl->valider($evenement);
        if (!$erreurs) {
            if ($ctrl->addEvenement($evenement)) {
                flash('ok', 'Enregistrement effectué.');
                redirect('Views/back/evenements/liste_evenements.php');
            }
            $erreurs[] = "Enregistrement impossible.";
        }
    }
}

$mode = 'ajouter';
$val = $evenement->toArray();
$options = (new LocalC())->options();
$titre = 'Ajouter un événement | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
require __DIR__ . '/_form_evenement.php';
require_once __DIR__ . '/../partials/fin.php';
