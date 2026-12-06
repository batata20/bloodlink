<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/CommentC.php';
require_once __DIR__ . '/../../../Controllers/ArticleC.php';

AuthC::requireRole('admin');

$ctrl = new CommentC();
$erreurs = [];
$commentaire = new Comment();

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $commentaire = Comment::fromArray($_POST);
        $commentaire->setUserId((int) $_SESSION['user_id']);
        $erreurs = $ctrl->validerAjout($commentaire);
        if (!$erreurs) {
            if ($ctrl->addComment($commentaire)) {
                flash('ok', 'Enregistrement effectué.');
                redirect('Views/back/commentaires/liste_commentaires.php');
            }
            $erreurs[] = "Enregistrement impossible : données invalides.";
        }
    }
}

$mode = 'ajouter';
$val = $commentaire->toArray();
$options = [
    'article_id' => (new ArticleC())->options(),
];
$titre = 'Ajouter un commentaire | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
require __DIR__ . '/_form_commentaire.php';
require_once __DIR__ . '/../partials/fin.php';
