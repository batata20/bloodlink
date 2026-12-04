<?php
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/CentreC.php';

AuthC::requireRole('admin');

if (!isPost() || !AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
    flash('error', 'Requête invalide.');
    redirect(cheminListeGestion('centre'));
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
$statut = (filter_input(INPUT_POST, 'status') ?: '');
$erreurs = (new CentreC())->changerStatut($id, $statut);

if ($erreurs) {
    flash('error', implode(' ', $erreurs));
} else {
    flash('ok', 'Statut mis à jour : ' . labels()['centre'][$statut] . '.');
}
redirect(cheminListeGestion('centre'));
