<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/SponsorC.php';

AuthC::requireRole('admin');

$ctrl = new SponsorC();
$id = (int) ($_GET['id'] ?? 0);
$row = $ctrl->getSponsor($id);
if (!$row) {
    afficherErreur(404);
}

$erreurs = [];
$sponsor = Sponsor::fromArray($row);

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $sponsor = Sponsor::fromArray($_POST);
        $sponsor->setId($id);
        $erreurs = $ctrl->valider($sponsor);
        if (!$erreurs) {
            if ($ctrl->updateSponsor($sponsor, $id)) {
                flash('ok', 'Modification enregistrée.');
                redirect('Views/back/sponsors/liste_sponsors.php');
            }
            $erreurs[] = "Enregistrement impossible : ce sponsor existe déjà.";
        }
    }
}

$mode = 'modifier';
$val = $sponsor->toArray();
$options = [];
$titre = 'Modifier un sponsor | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
require __DIR__ . '/_form_sponsor.php';
require_once __DIR__ . '/../partials/fin.php';
