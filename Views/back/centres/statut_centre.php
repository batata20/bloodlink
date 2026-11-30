<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/CentreC.php';

AuthC::requireRole('admin');

if (!isPost() || !AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
    flash('error', 'Requête invalide.');
    redirect('Views/back/centres/liste_centres.php');
}

$id = (int) ($_POST['id'] ?? 0);
$statut = (string) ($_POST['status'] ?? '');
$erreurs = (new CentreC())->changerStatut($id, $statut);

if ($erreurs) {
    flash('error', implode(' ', $erreurs));
} else {
    flash('ok', 'Statut mis à jour : ' . labels()['centre'][$statut] . '.');
}
redirect('Views/back/centres/liste_centres.php');
