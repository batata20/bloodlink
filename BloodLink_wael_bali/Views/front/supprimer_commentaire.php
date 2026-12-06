<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/CommentC.php';

AuthC::requireAuth();

if (!isPost() || !AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
    flash('error', 'Requête invalide.');
    redirect('Views/front/actualites.php');
}

$cc  = new CommentC();
$uid = (int) $_SESSION['user_id'];
$id  = (int) ($_POST['id'] ?? 0);
$row = $cc->getComment($id);

$retour = $row ? 'Views/front/article.php?id=' . (int) $row['article_id'] . '#commentaires' : 'Views/front/actualites.php';

// Chacun ne supprime que ses propres commentaires (l'administrateur passe par le Back Office).
if ($row && (int) $row['user_id'] === $uid && $cc->supprimerParAuteur($id, $uid)) {
    flash('ok', 'Votre commentaire a été supprimé.');
} else {
    flash('error', 'Suppression impossible : commentaire introuvable ou qui ne vous appartient pas.');
}
redirect($retour);
