<?php
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../controllers/UserC.php';

if (AuthC::isAuthenticated()) {
    redirect('frontoffice/changer_mot_de_passe.php');
}

$erreurs = [];
$envoye  = false;
$lien    = null;
if (isPost()) {
    $resultat = (new AuthC())->demanderReinitialisation($_POST);
    $erreurs  = $resultat['erreurs'];
    $lien     = $resultat['lien'];
    $envoye   = !$erreurs;
}

$titre = 'Mot de passe oublié | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <div class="auth-wrap">
        <div class="card auth-card">
            <h1>Mot de passe oublié</h1>

            <?php if ($envoye): ?>
                <div class="alert alert-success">
                    Si un compte correspond à cette adresse, un lien de réinitialisation valable 1 heure a été généré.
                </div>
                <?php if ($lien !== null): ?>
                    <p class="demo-link"><strong>Mode démonstration</strong> (aucun e-mail n'est envoyé) :<br>
                        <a href="<?= e($lien) ?>"><?= e($lien) ?></a></p>
                <?php endif; ?>
            <?php else: ?>
                <p class="muted">Saisissez l'adresse e-mail de votre compte : nous vous enverrons un lien pour choisir un nouveau mot de passe.</p>
                <form method="POST" novalidate data-validate<?= donneesServeur($erreurs) ?>>
                    <?= csrf_field() ?>
                    <label for="email">Adresse e-mail</label>
                    <input type="email" id="email" name="email" required maxlength="150" autocomplete="email" data-label="E-mail">
                    <button type="submit" class="btn btn-primary btn-block">Envoyer le lien</button>
                </form>
            <?php endif; ?>
            <p class="switch-link"><a href="<?= e(front('connexion.php')) ?>">Retour à la connexion</a></p>
        </div>
    </div>
</main>
<?php
require_once __DIR__ . '/partials/footer.php';
require_once __DIR__ . '/partials/scripts.php';
