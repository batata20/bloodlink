<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/ReponseC.php';

AuthC::requireRole('admin');

if (!isPost() || !AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
    flash('error', 'Requête invalide.');
    redirect('Views/back/reclamations/liste_reclamations.php');
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
$ctrl = new ReponseC();
$row = $id && $id > 0 ? $ctrl->getReponse($id) : null;
if (!$row) {
    flash('error', 'Réponse introuvable.');
    redirect('Views/back/reclamations/liste_reclamations.php');
}
if ($ctrl->deleteReponse($id)) {
    flash('ok', 'La réponse a été supprimée.');
} else {
    flash('error', 'Suppression impossible.');
}
redirect('Views/back/reclamations/detail_reclamation.php?id=' . (int) $row['reclamation_id']);
