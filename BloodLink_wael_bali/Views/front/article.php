<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/ArticleC.php';
require_once __DIR__ . '/../../Controllers/CommentC.php';

$ac = new ArticleC();
$cc = new CommentC();

$id = (int) ($_GET['id'] ?? 0);
$article = $ac->getArticleDetail($id);
if (!$article) {
    afficherErreur(404);
}

$connecte = AuthC::isAuthenticated();
$erreurs  = [];
$contenu  = '';

// Publication d'un commentaire (réservée aux utilisateurs connectés).
if (isPost()) {
    AuthC::requireAuth();
    $contenu = trim((string) ($_POST['content'] ?? ''));

    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $uid     = (int) $_SESSION['user_id'];
        $erreurs = $cc->validerPublication($id, $uid, $contenu);
        if (!$erreurs) {
            $statut      = $cc->moderationAuto($contenu);
            $commentaire = new Comment($id, $uid, $contenu, $statut);
            if ($cc->addComment($commentaire)) {
                flash('ok', $statut === 'visible'
                    ? 'Votre commentaire a été publié.'
                    : 'Votre commentaire est en attente de modération.');
                redirect('Views/front/article.php?id=' . $id . '#commentaires');
            }
            $erreurs[] = "Impossible d'enregistrer le commentaire.";
        }
    }
}

$uid          = $connecte ? (int) $_SESSION['user_id'] : 0;
$commentaires = $cc->commentairesArticle($id, $uid);

$titre = $article['title'] . ' | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <section class="wrap section narrow">
        <p><a href="<?= e(front('actualites.php')) ?>">&larr; Toutes les actualités</a></p>
        <span class="badge badge-user"><?= e($article['category']) ?></span>
        <h1><?= e($article['title']) ?></h1>
        <p class="muted">
            <?= e(dateFr($article['created_at'] ?? null)) ?>
            <?= !empty($article['author']) ? ' · par ' . e($article['author']) : '' ?>
            · <?= (int) ArticleC::tempsLecture($article['content']) ?> min de lecture
        </p>
        <div class="prose"><?= nl2br(e($article['content'])) ?></div>

        <h2 id="commentaires">Commentaires (<?= (int) $article['nb_commentaires'] ?>)</h2>
        <?= pullFlash() ?>

        <?php if ($connecte): ?>
            <?= afficherErreurs($erreurs) ?>
            <form class="card" method="POST" action="article.php?id=<?= (int) $id ?>#commentaires" novalidate data-validate>
                <?= csrf_field() ?>
                <label for="content">Votre commentaire</label>
                <textarea id="content" name="content" rows="4" minlength="3" maxlength="1000" required
                          data-label="Commentaire" data-counter="#cnt_content"><?= e($contenu) ?></textarea>
                <small id="cnt_content" class="form-hint"></small>
                <button class="btn btn-primary btn-block" type="submit">Publier</button>
            </form>
        <?php else: ?>
            <p class="card"><a href="<?= e(front('connexion.php')) ?>">Connectez-vous</a> pour commenter cet article.</p>
        <?php endif; ?>

        <?php foreach ($commentaires as $c): ?>
            <?php $mien = $connecte && (int) $c['user_id'] === $uid; ?>
            <article class="card comment">
                <p class="muted">
                    <strong><?= e($c['username']) ?></strong> · <?= e(dateFr($c['created_at'] ?? null)) ?>
                    <?php if ($c['status'] !== 'visible'): ?>
                        <span class="badge badge-pending">En attente de modération</span>
                    <?php endif; ?>
                </p>
                <p><?= nl2br(e($c['content'])) ?></p>
                <?php if ($mien): ?>
                    <div>
                        <?php if ($cc->peutModifier($c, $uid)): ?>
                            <a class="btn btn-outline" href="<?= e(front('modifier_commentaire.php?id=' . (int) $c['id'])) ?>">Modifier</a>
                        <?php endif; ?>
                        <form class="inline-form" method="POST" action="supprimer_commentaire.php" data-confirm="Supprimer votre commentaire ?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                            <button class="btn btn-outline" type="submit">Supprimer</button>
                        </form>
                    </div>
                <?php elseif ($connecte && $c['status'] === 'visible'): ?>
                    <?php /* Signalement : réservé aux commentaires des autres, visibles, une seule fois par utilisateur */ ?>
                    <p class="muted">
                        <?php if ((int) $c['deja_signale'] > 0): ?>
                            <span class="badge badge-pending">Signalé par vous</span>
                        <?php else: ?>
                            <a href="<?= e(front('signaler_commentaire.php?id=' . (int) $c['id'])) ?>">Signaler</a>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
        <?php if (!$commentaires): ?><p class="muted">Aucun commentaire pour le moment. Soyez le premier !</p><?php endif; ?>
    </section>
</main>
<?php
require_once __DIR__ . '/partials/footer.php';
require_once __DIR__ . '/partials/scripts.php';
