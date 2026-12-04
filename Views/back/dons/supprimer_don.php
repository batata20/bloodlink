<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/DonationC.php';

AuthC::requireRole('admin');

if (!isPost() || !AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
    flash('error', 'Requête invalide.');
    redirect('Views/back/dons/liste_dons.php');
}

if ((new DonationC())->deleteDonation((int) ($_POST['id'] ?? 0))) {
    flash('ok', 'Élément supprimé.');
} else {
    flash('error', "Suppression impossible : l'élément est introuvable.");
}
redirect('Views/back/dons/liste_dons.php');
