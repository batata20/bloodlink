<?php
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/CentreC.php';
require_once __DIR__ . '/../../controllers/AdresseC.php';

AuthC::requireRole('admin');

$ctrl = new CentreC();
$erreurs = [];
$centre = new Centre();

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $centre = Centre::fromArray($_POST);
        $erreurs = $ctrl->valider($centre);
        if (!$erreurs) {
            if ($ctrl->addCentre($centre)) {
                flash('ok', 'Centre ajouté avec le statut « En attente ».');
                redirect(cheminListeGestion('centre'));
            }
            $erreurs[] = 'Enregistrement impossible.';
        }
    }
}

$mode = 'ajouter';
$val = $centre->toArray();
$options = [
    'adresse_id' => (new AdresseC())->options(),
];
$titre = 'Ajouter un centre | BloodLink';
require_once __DIR__ . '/../partials/debut.php';
require __DIR__ . '/_form_centre.php';
require_once __DIR__ . '/../partials/fin.php';
