<?php
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../controllers/UserC.php';

// Le jeton figure dans l'URL : on empêche qu'il soit transmis dans l'en-tête Referer.
header('Referrer-Policy: no-referrer');

$jeton = (string) ($_GET['token'] ?? '');
$ctrl  = new UserC();
$valide = $ctrl->trouverJetonValide($jeton) !== null;

$erreurs = [];
if ($valide && isPost()) {
    $erreurs = (new AuthC())->reinitialiserMotDePasse($jeton, $_POST);
    if (!$erreurs) {
        flash('ok', 'Mot de passe réinitialisé : vous pouvez maintenant vous connecter.');
        redirect('frontoffice/connexion.php');
    }
    // le jeton a pu expirer entre-temps
    $valide = $ctrl->trouverJetonValide($jeton) !== null;
}

$titre = 'Nouveau mot de passe | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <div class="auth-wrap">
        <div class="card auth-card">
            <h1>Nouveau mot de passe</h1>

            <?php if (!$valide): ?>
                <div class="alert alert-error">Ce lien est invalide ou a expiré.</div>
                <p class="switch-link"><a href="<?= e(front('mot_de_passe_oublie.php')) ?>">Faire une nouvelle demande</a></p>
            <?php else: ?>
                <form method="POST" novalidate data-validate<?= donneesServeur($erreurs) ?>>
                    <?= csrf_field() ?>
                    <label for="password">Nouveau mot de passe (8 caractères min., une lettre et un chiffre)</label>
                    <input type="password" id="password" name="password" required minlength="8" maxlength="72"
                           pattern="(?=.*[A-Za-z])(?=.*[0-9]).{8,72}" data-pattern-message="8 caractères minimum dont une lettre et un chiffre"
                           autocomplete="new-password" data-label="Nouveau mot de passe">

                    <label for="password_confirm">Confirmer le mot de passe</label>
                    <input type="password" id="password_confirm" name="password_confirm" required
                           autocomplete="new-password" data-label="Confirmation" data-match="#password">

                    <button type="submit" class="btn btn-primary btn-block">Enregistrer</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</main>
<?php
require_once __DIR__ . '/partials/footer.php';
require_once __DIR__ . '/partials/scripts.php';
