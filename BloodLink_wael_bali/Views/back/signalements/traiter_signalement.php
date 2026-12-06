<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/SignalementC.php';

AuthC::requireRole('admin');

// Action qui modifie des données : POST + jeton CSRF obligatoires (jamais en GET).
if (!isPost() || !AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
    flash('error', 'Requête invalide.');
    redirect('Views/back/signalements/liste_signalements.php');
}

$ctrl = new SignalementC();
$id = (int) ($_POST['id'] ?? 0);
$decision = (string) ($_POST['decision'] ?? '');

if (!$ctrl->commentaire($id)) {
    flash('error', 'Commentaire introuvable.');
} elseif ($ctrl->decider($id, $decision)) {
    flash('ok', $decision === 'conserver'
        ? 'Commentaire conservé : il est visible et les signalements sont classés.'
        : 'Commentaire masqué : les signalements sont classés.');
} else {
    flash('error', 'Décision impossible : valeur invalide ou erreur d\'enregistrement.');
}
redirect('Views/back/signalements/liste_signalements.php');
