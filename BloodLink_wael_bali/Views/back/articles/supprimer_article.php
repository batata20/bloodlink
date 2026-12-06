<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/ArticleC.php';

AuthC::requireRole('admin');

if (!isPost() || !AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
    flash('error', 'Requête invalide.');
    redirect('Views/back/articles/liste_articles.php');
}

$ctrl = new ArticleC();
$id = (int) ($_POST['id'] ?? 0);

if ($ctrl->deleteArticle($id)) {
    flash('ok', 'Article supprimé avec ses commentaires.');
} else {
    flash('error', 'Suppression impossible : article introuvable.');
}
redirect('Views/back/articles/liste_articles.php');
