<?php
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/AdresseC.php';

AuthC::requireRole('admin');

if (!isPost() || !AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
    flash('error', 'Requête invalide.');
    redirect(cheminListeGestion('adresse'));
}

$ctrl = new AdresseC();
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
$nb = $ctrl->nbCentres($id);

if ($nb > 0) {
    flash('error', "Suppression impossible : $nb centre(s) sont rattachés à cette adresse.");
} elseif ($ctrl->deleteAdresse($id)) {
    flash('ok', 'Adresse supprimée.');
} else {
    flash('error', 'Suppression impossible ou adresse introuvable.');
}
redirect(cheminListeGestion('adresse'));
