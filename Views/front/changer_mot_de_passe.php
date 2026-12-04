<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/UserC.php';

AuthC::requireAuth();

$erreurs = [];
if (isPost()) {
    $erreurs = (new AuthC())->changerMotDePasse((int) $_SESSION['user_id'], $_POST);
    if (!$erreurs) {
        flash('ok', 'Mot de passe modifié.');
        redirect('Views/front/mon_compte.php');
    }
}

$titre = 'Changer mon mot de passe | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <div class="auth-wrap">
        <div class="card auth-card">
            <h1>Changer mon mot de passe</h1>

            <form method="POST" novalidate data-validate<?= donneesServeur($erreurs) ?>>
                <?= csrf_field() ?>
                <label for="current_password">Mot de passe actuel</label>
                <input type="password" id="current_password" name="current_password" required
                       autocomplete="current-password" data-label="Mot de passe actuel">

                <label for="password">Nouveau mot de passe (8 caractères min., une lettre et un chiffre)</label>
                <input type="password" id="password" name="password" required minlength="8" maxlength="72"
                       pattern="(?=.*[A-Za-z])(?=.*[0-9]).{8,72}" data-pattern-message="8 caractères minimum dont une lettre et un chiffre"
                       autocomplete="new-password" data-label="Nouveau mot de passe">

                <label for="password_confirm">Confirmer le nouveau mot de passe</label>
                <input type="password" id="password_confirm" name="password_confirm" required
                       autocomplete="new-password" data-label="Confirmation" data-match="#password">

                <button type="submit" class="btn btn-primary btn-block">Modifier le mot de passe</button>
            </form>
            <p class="switch-link"><a href="<?= e(front('mon_compte.php')) ?>">Retour à mon compte</a></p>
        </div>
    </div>
</main>
<?php
require_once __DIR__ . '/partials/footer.php';
require_once __DIR__ . '/partials/scripts.php';
