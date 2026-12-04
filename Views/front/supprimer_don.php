<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/DonationC.php';

AuthC::requireAuth();

if (!isPost() || !AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
    flash('error', 'Requête invalide.');
    redirect('Views/front/dons.php');
}

if ((new DonationC())->deleteDonation((int) ($_POST['id'] ?? 0), (int) $_SESSION['user_id'])) {
    flash('ok', 'Don supprimé.');
} else {
    flash('error', 'Suppression impossible : don introuvable.');
}
redirect('Views/front/dons.php');
