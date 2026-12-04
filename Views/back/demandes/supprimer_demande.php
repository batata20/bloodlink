<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/BloodRequestC.php';

AuthC::requireStaff();

if (!isPost() || !AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
    flash('error', 'Requête invalide.');
    redirect('Views/back/demandes/liste_demandes.php');
}

if ((new BloodRequestC())->deleteRequest((int) ($_POST['id'] ?? 0))) {
    flash('ok', 'Élément supprimé.');
} else {
    flash('error', "Suppression impossible : l'élément est introuvable.");
}
redirect('Views/back/demandes/liste_demandes.php');
