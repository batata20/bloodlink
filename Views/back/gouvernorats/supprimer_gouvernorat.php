<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/GouvernoratC.php';

AuthC::requireRole('admin');

if (!isPost() || !AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
    flash('error', 'Requête invalide.');
    redirect('Views/back/gouvernorats/liste_gouvernorats.php');
}

$ctrl = new GouvernoratC();
$id = (int) ($_POST['id'] ?? 0);
$nb = $ctrl->nbCentres($id);

if ($nb > 0) {
    flash('error', "Suppression impossible : $nb centre(s) sont rattachés à ce gouvernorat.");
} elseif ($ctrl->deleteGouvernorat($id)) {
    flash('ok', 'Gouvernorat supprimé.');
} else {
    flash('error', 'Suppression impossible ou gouvernorat introuvable.');
}
redirect('Views/back/gouvernorats/liste_gouvernorats.php');
