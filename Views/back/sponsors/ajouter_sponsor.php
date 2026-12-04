<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/SponsorC.php';

AuthC::requireRole('admin');

$ctrl = new SponsorC();
$erreurs = [];
$sponsor = new Sponsor();

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $sponsor = Sponsor::fromArray($_POST);
        $sponsor->setId(null);
        $erreurs = $ctrl->valider($sponsor);
        if (!$erreurs) {
            if ($ctrl->addSponsor($sponsor)) {
                flash('ok', 'Enregistrement effectué.');
                redirect('Views/back/sponsors/liste_sponsors.php');
            }
            $erreurs[] = "Enregistrement impossible : ce sponsor existe déjà.";
        }
    }
}

$mode = 'ajouter';
$val = $sponsor->toArray();
$options = [];
$titre = 'Ajouter un sponsor | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
require __DIR__ . '/_form_sponsor.php';
require_once __DIR__ . '/../partials/fin.php';
