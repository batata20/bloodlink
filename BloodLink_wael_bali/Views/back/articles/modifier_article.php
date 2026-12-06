<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/ArticleC.php';

AuthC::requireRole('admin');

$ctrl = new ArticleC();
$id = (int) ($_GET['id'] ?? 0);
$row = $ctrl->getArticle($id);
if (!$row) {
    afficherErreur(404);
}

$erreurs = [];
$article = Article::fromArray($row);

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $article = Article::fromArray($_POST);
        $article->setId($id);
        $erreurs = $ctrl->valider($article, $id);
        if (!$erreurs) {
            if ($ctrl->updateArticle($article, $id)) {
                flash('ok', 'Modification enregistrée.');
                redirect('Views/back/articles/liste_articles.php');
            }
            $erreurs[] = "Enregistrement impossible : ce titre existe déjà.";
        }
    }
}

$mode = 'modifier';
$val = $article->toArray();
$options = [
    'category_id' => $ctrl->optionsCategories(),
];
$titre = 'Modifier un article | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
require __DIR__ . '/_form_article.php';
require_once __DIR__ . '/../partials/fin.php';
