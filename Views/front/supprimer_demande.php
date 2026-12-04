<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/BloodRequestC.php';

AuthC::requireAuth();

if (!isPost() || !AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
    flash('error', 'Requête invalide.');
    redirect('Views/front/demandes.php');
}

if ((new BloodRequestC())->deleteRequest((int) ($_POST['id'] ?? 0), (int) $_SESSION['user_id'])) {
    flash('ok', 'Demande supprimée.');
} else {
    flash('error', 'Suppression impossible : demande introuvable.');
}
redirect('Views/front/demandes.php');
