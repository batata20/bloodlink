<?php
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/CentreC.php';

AuthC::requireRole('admin');

if (!isPost() || !AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
    flash('error', 'Requête invalide.');
    redirect(cheminListeGestion('centre'));
}

$ctrl = new CentreC();
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
$raisons = $ctrl->raisonsBlocageSuppression($id);

if ($raisons) {
    flash('error', 'Suppression impossible, ce centre est lié à : ' . implode(', ', $raisons) . '. Suspendez-le plutôt.');
} elseif ($ctrl->deleteCentre($id)) {
    flash('ok', 'Centre supprimé.');
} else {
    flash('error', 'Suppression impossible ou centre introuvable.');
}
redirect(cheminListeGestion('centre'));
