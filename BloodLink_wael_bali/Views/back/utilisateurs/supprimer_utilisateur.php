<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/UserC.php';

AuthC::requireRole('admin');

if (!isPost() || !AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
    flash('error', 'Requête invalide.');
    redirect('Views/back/utilisateurs/liste_utilisateurs.php');
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    flash('error', 'Identifiant du compte invalide.');
    redirect('Views/back/utilisateurs/liste_utilisateurs.php');
}

if ($id === (int) $_SESSION['user_id']) {
    flash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
    redirect('Views/back/utilisateurs/liste_utilisateurs.php');
}

if ((new UserC())->deleteUser($id)) {
    flash('ok', 'Le compte a été supprimé avec succès.');
} else {
    flash('error', 'Suppression impossible : compte introuvable.');
}
redirect('Views/back/utilisateurs/liste_utilisateurs.php');
