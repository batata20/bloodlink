<?php
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/AdresseC.php';

AuthC::requireRole('admin');

$ctrl = new AdresseC();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$row = $ctrl->getAdresse($id);
if (!$row) {
    afficherErreur(404);
}

$erreurs = [];
$adresse = Adresse::fromArray($row);

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $adresse = Adresse::fromArray($_POST);
        $adresse->setId($id);
        $erreurs = $ctrl->valider($adresse, $id);
        if (!$erreurs) {
            if ($ctrl->updateAdresse($adresse, $id)) {
                flash('ok', 'Modification enregistrée.');
                redirect(cheminListeGestion('adresse'));
            }
            $erreurs[] = 'Enregistrement impossible.';
        }
    }
}

$mode = 'modifier';
$val = $adresse->toArray();
$options = [];
$titre = 'Modifier une adresse | BloodLink';
require_once __DIR__ . '/../partials/debut.php';
require __DIR__ . '/_form_adresse.php';
require_once __DIR__ . '/../partials/fin.php';
