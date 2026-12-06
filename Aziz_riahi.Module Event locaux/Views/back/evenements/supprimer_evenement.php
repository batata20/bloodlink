<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/EvenementC.php';

AuthC::requireRole('admin');

if (!isPost() || !AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
    flash('error', 'Requête invalide.');
    redirect('Views/back/evenements/liste_evenements.php');
}

$ctrl = new EvenementC();
if ($ctrl->deleteEvenement((int) ($_POST['id'] ?? 0))) {
    flash('ok', 'Élément supprimé.');
} else {
    flash('error', 'Suppression impossible : cet événement n’existe plus.');
}
redirect('Views/back/evenements/liste_evenements.php');
