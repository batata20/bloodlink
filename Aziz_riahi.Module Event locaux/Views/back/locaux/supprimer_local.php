<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/LocalC.php';

AuthC::requireRole('admin');

if (!isPost() || !AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
    flash('error', 'Requête invalide.');
    redirect('Views/back/locaux/liste_locaux.php');
}

$ctrl = new LocalC();
$id = (int) ($_POST['id'] ?? 0);
$row = $ctrl->getLocal($id);

if ($row && $ctrl->deleteLocal($id)) {
    $ctrl->supprimerPhoto($row['photo']);
    flash('ok', 'Élément supprimé.');
} else {
    flash('error', 'Suppression impossible : retirez d’abord les événements de ce local, ou vérifiez qu’il existe.');
}
redirect('Views/back/locaux/liste_locaux.php');
