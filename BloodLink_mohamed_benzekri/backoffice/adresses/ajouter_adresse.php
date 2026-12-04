<?php
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/AdresseC.php';

AuthC::requireRole('admin');

$ctrl = new AdresseC();
$erreurs = [];
$adresse = new Adresse();

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $adresse = Adresse::fromArray($_POST);
        $erreurs = $ctrl->valider($adresse);
        if (!$erreurs) {
            if ($ctrl->addAdresse($adresse)) {
                flash('ok', 'Enregistrement effectué.');
                redirect(cheminListeGestion('adresse'));
            }
            $erreurs[] = 'Enregistrement impossible.';
        }
    }
}

$mode = 'ajouter';
$val = $adresse->toArray();
$options = [];
$titre = 'Ajouter une adresse | BloodLink';
require_once __DIR__ . '/../partials/debut.php';
require __DIR__ . '/_form_adresse.php';
require_once __DIR__ . '/../partials/fin.php';
