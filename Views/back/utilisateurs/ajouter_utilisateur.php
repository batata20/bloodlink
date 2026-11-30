<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/UserC.php';
require_once __DIR__ . '/../../../Controllers/CentreC.php';

AuthC::requireRole('admin');

$ctrl = new UserC();
$erreurs = [];
$utilisateur = new User();

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $utilisateur = User::fromArray($_POST);
        $utilisateur->setPassword('');
        $motDePasse = (string) ($_POST['password'] ?? '');
        $erreurs = $ctrl->valider($utilisateur, $motDePasse, (string) ($_POST['password_confirm'] ?? ''), 0);
        if (!$erreurs) {
            $utilisateur->setPassword(password_hash($motDePasse, PASSWORD_DEFAULT));
            if ($ctrl->addUser($utilisateur)) {
                flash('ok', 'Compte créé.');
                redirect('Views/back/utilisateurs/liste_utilisateurs.php');
            }
            $erreurs[] = 'Enregistrement impossible : données invalides ou doublon.';
        }
    }
}

$ctrl->renderBack('utilisateurs/_form_utilisateur', [
    'mode' => 'ajouter',
    'val' => $utilisateur->toArray(),
    'options' => ['centre_id' => (new CentreC())->options()],
    'erreurs' => $erreurs,
    'estMoi' => false,
], 'Ajouter un utilisateur | BloodLink Admin');
