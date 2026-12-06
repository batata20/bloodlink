<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/UserC.php';
require_once __DIR__ . '/../../../Controllers/CentreC.php';

AuthC::requireRole('admin');

$ctrl = new UserC();
$id = (int) ($_GET['id'] ?? 0);
$row = $ctrl->getUser($id);
if (!$row) {
    afficherErreur(404);
}

$estMoi = $id === (int) $_SESSION['user_id'];
$erreurs = [];
$utilisateur = User::fromArray($row);

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $utilisateur = User::fromArray($_POST);
        $utilisateur->setId($id);
        $utilisateur->setPassword('');
        $motDePasse = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['password_confirm'] ?? '');
        // Mot de passe vide = inchangé : on ne le valide que s'il est saisi.
        $erreurs = $ctrl->valider($utilisateur, $motDePasse !== '' ? $motDePasse : null, $confirmation, $id);

        if (!$erreurs) {
            $garde = $ctrl->erreurGarde($id, $utilisateur->getRole(), $utilisateur->getActive(), (int) $_SESSION['user_id']);
            if ($garde !== null) {
                $erreurs[] = $garde;
            }
        }
        if (!$erreurs) {
            $nouveauHash = $motDePasse !== '' ? password_hash($motDePasse, PASSWORD_DEFAULT) : null;
            if ($ctrl->updateUser($utilisateur, $id, $nouveauHash)) {
                if ($estMoi) {
                    $_SESSION['username'] = $utilisateur->getUsername();
                }
                flash('ok', 'Modification enregistrée.');
                redirect('Views/back/utilisateurs/liste_utilisateurs.php');
            }
            $erreurs[] = 'Enregistrement impossible : données invalides ou doublon.';
        }
    }
}

$ctrl->renderBack('utilisateurs/_form_utilisateur', [
    'mode' => 'modifier',
    'val' => $utilisateur->toArray(),
    'options' => ['centre_id' => (new CentreC())->options()],
    'erreurs' => $erreurs,
    'estMoi' => $estMoi,
], 'Modifier un utilisateur | BloodLink Admin');
