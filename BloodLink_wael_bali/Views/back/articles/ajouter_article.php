<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/ArticleC.php';

AuthC::requireRole('admin');

$ctrl = new ArticleC();
$erreurs = [];
$article = new Article();

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $article = Article::fromArray($_POST);
        $article->setAuthorId((int) $_SESSION['user_id']);
        $erreurs = $ctrl->valider($article);
        if (!$erreurs) {
            if ($ctrl->addArticle($article)) {
                flash('ok', 'Enregistrement effectué.');
                redirect('Views/back/articles/liste_articles.php');
            }
            $erreurs[] = "Enregistrement impossible : ce titre existe déjà.";
        }
    }
}

$mode = 'ajouter';
$val = $article->toArray();
$options = [
    'category_id' => $ctrl->optionsCategories(),
];
$titre = 'Ajouter un article | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
require __DIR__ . '/_form_article.php';
require_once __DIR__ . '/../partials/fin.php';
