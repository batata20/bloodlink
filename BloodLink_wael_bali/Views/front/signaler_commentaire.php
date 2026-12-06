<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/SignalementC.php';

// Seul un utilisateur connecté peut signaler (un compte banni est déjà déconnecté par AuthC).
AuthC::requireAuth();

$sc  = new SignalementC();
$uid = (int) $_SESSION['user_id'];
$id  = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$comment = $sc->commentaire($id);
if (!$comment) {
    afficherErreur(404);
}

$retour  = 'Views/front/article.php?id=' . (int) $comment['article_id'] . '#commentaires';
$erreurs = [];
$motif   = '';
$details = '';

if (isPost()) {
    $motif   = (string) ($_POST['reason'] ?? '');
    $details = trim((string) ($_POST['details'] ?? ''));

    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        // le serveur revalide toujours, même si le JavaScript a déjà contrôlé le formulaire
        $erreurs = $sc->valider($id, $uid, $motif, $details);
        if (!$erreurs) {
            $resultat = $sc->signaler($id, $uid, $motif, $details);
            if ($resultat['ok']) {
                flash('ok', 'Merci, votre signalement a été transmis à la modération.');
                redirect($retour);
            }
            $erreurs[] = "Impossible d'enregistrer le signalement (peut-être déjà signalé).";
        }
    }
}

// GET : on refuse tout de suite si le signalement est impossible (propre commentaire, déjà signalé, masqué)
if (!isPost()) {
    $avant = $sc->valider($id, $uid, 'spam', '');
    if ($avant) {
        flash('error', $avant[0]);
        redirect($retour);
    }
}

$titre = 'Signaler un commentaire | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <section class="wrap section narrow">
        <h1>Signaler un commentaire</h1>
        <p class="muted">Article : <strong><?= e($comment['article']) ?></strong></p>
        <blockquote class="card"><?= nl2br(e(mb_strimwidth((string) $comment['content'], 0, 300, '…'))) ?></blockquote>

        <?= afficherErreurs($erreurs) ?>
        <form class="card" method="POST" action="signaler_commentaire.php?id=<?= (int) $id ?>" novalidate data-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $id ?>">

            <label for="reason">Motif *</label>
            <select id="reason" name="reason" required data-label="Motif">
                <option value="">Choisir…</option>
                <?php foreach (SignalementC::MOTIFS as $cle => $libelle): ?>
                    <option value="<?= e($cle) ?>" <?= $motif === $cle ? 'selected' : '' ?>><?= e($libelle) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="details">Précision (obligatoire pour « Autre »)</label>
            <textarea id="details" name="details" rows="3" maxlength="255"
                      data-label="Précision" data-counter="#cnt_details"><?= e($details) ?></textarea>
            <small id="cnt_details" class="form-hint"></small>

            <button class="btn btn-primary btn-block" type="submit">Envoyer le signalement</button>
            <p class="text-center"><a href="<?= e(url($retour)) ?>">Annuler</a></p>
        </form>
    </section>
</main>
<script>
// Motif « Autre » : la précision devient obligatoire (5 caractères minimum). Le serveur revérifie de toute façon.
(function () {
    var motif = document.getElementById('reason');
    var details = document.getElementById('details');
    function maj() {
        var autre = motif.value === 'autre';
        details.required = autre;
        if (autre) { details.setAttribute('minlength', '5'); } else { details.removeAttribute('minlength'); }
    }
    motif.addEventListener('change', maj);
    maj();
})();
</script>
<?php
require_once __DIR__ . '/partials/footer.php';
require_once __DIR__ . '/partials/scripts.php';
