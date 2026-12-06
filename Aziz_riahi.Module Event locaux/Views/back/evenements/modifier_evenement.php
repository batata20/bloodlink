<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/EvenementC.php';
require_once __DIR__ . '/../../../Controllers/LocalC.php';

AuthC::requireRole('admin');

$ctrl = new EvenementC();
$id = (int) ($_GET['id'] ?? 0);
$row = $ctrl->getEvenement($id);
if (!$row) {
    afficherErreur(404);
}

$erreurs = [];
$evenement = Evenement::fromArray($row);

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $evenement = Evenement::fromArray($_POST);
        $evenement->setId($id);
        $erreurs = $ctrl->valider($evenement);
        if (!$erreurs) {
            if ($ctrl->updateEvenement($evenement, $id)) {
                flash('ok', 'Modification enregistrée.');
                redirect('Views/back/evenements/liste_evenements.php');
            }
            $erreurs[] = "Enregistrement impossible.";
        }
    }
}

$mode = 'modifier';
$val = $evenement->toArray();
$options = (new LocalC())->options();
$titre = 'Modifier un événement | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
require __DIR__ . '/_form_evenement.php';
require_once __DIR__ . '/../partials/fin.php';
