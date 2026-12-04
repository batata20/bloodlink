<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/SponsorC.php';

AuthC::requireRole('admin');

if (!isPost() || !AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
    flash('error', 'Requête invalide.');
    redirect('Views/back/sponsors/liste_sponsors.php');
}

$ctrl = new SponsorC();
$id = (int) ($_POST['id'] ?? 0);

if ($ctrl->deleteSponsor($id)) {
    flash('ok', 'Élément supprimé.');
} else {
    flash('error', 'Suppression impossible : retirez d’abord le contrat associé, ou vérifiez que le sponsor existe.');
}
redirect('Views/back/sponsors/liste_sponsors.php');
