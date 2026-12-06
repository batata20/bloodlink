<?php
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/CentreC.php';
require_once __DIR__ . '/../../controllers/AdresseC.php';

AuthC::requireRole('admin');

$ctrl = new CentreC();
$erreurs = [];
$centre = new Centre();
$adresse = new Adresse();
$adresseC = new AdresseC();

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $centre = Centre::fromArray($_POST);
        $adresse = Adresse::fromArray([
            'name' => $_POST['adresse_name'] ?? '',
            'code' => $_POST['code'] ?? '',
            'region' => $_POST['region'] ?? '',
            'ville_id' => $_POST['ville_id'] ?? '',
            'latitude' => $_POST['adresse_latitude'] ?? '',
            'longitude' => $_POST['adresse_longitude'] ?? '',
        ]);
        $centre->setAddress($adresse->getName());
        $centre->setPostalCode($adresse->getCode());
        $erreurs = $adresseC->valider($adresse);
        $erreurs = array_merge($erreurs, $ctrl->valider($centre, null, false));
        if (!$erreurs) {
            if ($ctrl->addCentreAvecAdresse($centre, $adresse)) {
                flash('ok', 'Centre et adresse ajoutés ensemble avec le statut « En attente ».');
                redirect(cheminListeGestion('centre'));
            }
            $erreurs[] = 'Enregistrement impossible. Aucune donnée n’a été enregistrée.';
        }
    }
}

$mode = 'ajouter';
$val = $centre->toArray();
$adresseVal = $adresse->toArray();
$options = ['villes' => $adresseC->optionsVilles()];
$titre = 'Ajouter un centre | BloodLink';
require_once __DIR__ . '/../partials/debut.php';
require __DIR__ . '/_form_centre.php';
require_once __DIR__ . '/../partials/fin.php';
