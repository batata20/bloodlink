<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/ReclamationC.php';

AuthC::requireRole('admin');

if (!isPost() || !AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
    flash('error', 'Requête invalide.');
    redirect('Views/back/reclamations/liste_reclamations.php');
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    flash('error', 'Identifiant de réclamation invalide.');
} elseif ((new ReclamationC())->deleteReclamation($id)) {
    flash('ok', 'La réclamation et ses réponses ont été supprimées.');
} else {
    flash('error', 'Suppression impossible : réclamation introuvable.');
}
redirect('Views/back/reclamations/liste_reclamations.php');
