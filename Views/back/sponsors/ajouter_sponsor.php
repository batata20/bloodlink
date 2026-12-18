<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/SponsorC.php';

AuthC::requireRole('admin');
$ctrl = new SponsorC();
$erreurs = [];
$sponsor = new Sponsor();
$hasLogo = false;
$supprimerLogo = false;

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Si vous avez envoyé une image, vérifiez aussi sa taille.';
    } else {
        $sponsor = Sponsor::fromArray($_POST);
        $sponsor->setId(null);
        $erreurs = $ctrl->valider($sponsor);
        $logo = null;
        try {
            $logo = $ctrl->lireLogo($_FILES['logo'] ?? []);
        } catch (InvalidArgumentException $e) {
            $erreurs[] = $e->getMessage();
        }
        if (!$erreurs) {
            if ($ctrl->addSponsor($sponsor, $logo)) {
                flash('ok', 'Sponsor enregistré.');
                redirect('Views/back/sponsors/liste_sponsors.php');
            }
            $erreurs[] = $ctrl->getDerniereErreur();
        }
    }
}

$mode = 'ajouter';
$val = $sponsor->toArray();
$titre = 'Ajouter un sponsor | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
require __DIR__ . '/_form_sponsor.php';
require_once __DIR__ . '/../partials/fin.php';
