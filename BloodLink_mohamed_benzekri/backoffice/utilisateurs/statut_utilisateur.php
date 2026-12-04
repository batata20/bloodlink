<?php
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/UserC.php';

AuthC::requireRole('admin');

if (!isPost() || !AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
    flash('error', 'Requête invalide.');
    redirect('backoffice/utilisateurs/liste_utilisateurs.php');
}

$ctrl = new UserC();
$id = (int) ($_POST['id'] ?? 0);
$actif = ($_POST['actif'] ?? '') === '1' ? 1 : 0;
$cible = $ctrl->getUser($id);

if (!$cible) {
    flash('error', 'Compte introuvable.');
} elseif (($garde = $ctrl->erreurGarde($id, $cible['role'], $actif, (int) $_SESSION['user_id'])) !== null) {
    flash('error', $garde);
} elseif ($ctrl->setActive($id, $actif)) {
    flash('ok', $actif ? 'Compte débanni.' : 'Compte banni.');
} else {
    flash('error', 'Changement de statut impossible.');
}
redirect('backoffice/utilisateurs/liste_utilisateurs.php');
