<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/CommentC.php';

AuthC::requireRole('admin');

$ctrl = new CommentC();
$id = (int) ($_GET['id'] ?? 0);
$row = $ctrl->getComment($id);
if (!$row) {
    afficherErreur(404);
}

$erreurs = [];
$commentaire = Comment::fromArray($row);

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $commentaire = Comment::fromArray($_POST);
        $commentaire->setId($id);
        $erreurs = $ctrl->valider($commentaire);
        if (!$erreurs) {
            if ($ctrl->updateComment($commentaire, $id)) {
                flash('ok', 'Modification enregistrée.');
                redirect('Views/back/commentaires/liste_commentaires.php');
            }
            $erreurs[] = "Enregistrement impossible : données invalides ou doublon.";
        }
    }
}

$mode = 'modifier';
$val = $commentaire->toArray();
$options = [];
$titre = 'Modifier un commentaire | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
require __DIR__ . '/_form_commentaire.php';
require_once __DIR__ . '/../partials/fin.php';
