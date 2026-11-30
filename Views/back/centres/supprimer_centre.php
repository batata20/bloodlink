<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/CentreC.php';

AuthC::requireRole('admin');

if (!isPost() || !AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
    flash('error', 'Requête invalide.');
    redirect('Views/back/centres/liste_centres.php');
}

$ctrl = new CentreC();
$id = (int) ($_POST['id'] ?? 0);
$raisons = $ctrl->raisonsBlocageSuppression($id);

if ($raisons) {
    flash('error', 'Suppression impossible, ce centre est lié à : ' . implode(', ', $raisons) . '. Suspendez-le plutôt.');
} elseif ($ctrl->deleteCentre($id)) {
    flash('ok', 'Centre supprimé.');
} else {
    flash('error', 'Suppression impossible ou centre introuvable.');
}
redirect('Views/back/centres/liste_centres.php');
