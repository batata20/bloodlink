<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/CommentC.php';

AuthC::requireAuth();

$cc  = new CommentC();
$uid = (int) $_SESSION['user_id'];
$id  = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$row = $cc->getComment($id);
if (!$row) {
    afficherErreur(404);
}

$retour = 'Views/front/article.php?id=' . (int) $row['article_id'] . '#commentaires';
if (!$cc->peutModifier($row, $uid)) {
    flash('error', 'Ce commentaire ne peut plus être modifié (délai de ' . $cc->delaiEdition() . ' minutes dépassé, commentaire masqué ou autre auteur).');
    redirect($retour);
}

$erreurs = [];
$contenu = (string) $row['content'];

if (isPost()) {
    $contenu = trim((string) ($_POST['content'] ?? ''));
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $erreurs = $cc->validerContenu($contenu);
        if (!$erreurs) {
            $statut = $cc->moderationAuto($contenu);
            if ($cc->modifierParAuteur($id, $uid, $contenu, $statut)) {
                flash('ok', $statut === 'visible'
                    ? 'Votre commentaire a été modifié.'
                    : 'Votre commentaire est en attente de modération.');
                redirect($retour);
            }
            $erreurs[] = "Impossible d'enregistrer la modification.";
        }
    }
}

$titre = 'Modifier mon commentaire | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <section class="wrap section narrow">
        <h1>Modifier mon commentaire</h1>
        <p class="muted">Article : <strong><?= e($row['article']) ?></strong></p>
        <?= afficherErreurs($erreurs) ?>
        <form class="card" method="POST" action="modifier_commentaire.php?id=<?= (int) $id ?>" novalidate data-validate>
            <?= csrf_field() ?>
            <label for="content">Commentaire</label>
            <textarea id="content" name="content" rows="5" minlength="3" maxlength="1000" required
                      data-label="Commentaire" data-counter="#cnt_content"><?= e($contenu) ?></textarea>
            <small id="cnt_content" class="form-hint"></small>
            <button class="btn btn-primary btn-block" type="submit">Enregistrer</button>
            <p class="text-center"><a href="<?= e(url($retour)) ?>">Annuler</a></p>
        </form>
    </section>
</main>
<?php
require_once __DIR__ . '/partials/footer.php';
require_once __DIR__ . '/partials/scripts.php';
