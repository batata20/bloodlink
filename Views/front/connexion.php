<?php
require_once __DIR__ . '/../../init.php';

if (AuthC::isAuthenticated()) {
    redirect(accueilPour((string) ($_SESSION['role'] ?? '')));
}

$erreurs = [];
if (isPost()) {
    $erreurs = (new AuthC())->login($_POST);
    if (!$erreurs) {
        redirect(accueilPour((string) $_SESSION['role']));
    }
}
$succes = !empty($_GET['inscrit'])
    ? 'Compte créé avec succès, vous pouvez maintenant vous connecter.'
    : '';
if ($flash = pullFlashData()) {
    if ($flash[0] === 'ok') {
        $succes = $flash[1];
    } else {
        $erreurs[] = $flash[1];
    }
}

$titre = 'Connexion | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <div class="auth-wrap">
        <div class="card auth-card">
            <h1>Connexion</h1>

            <form method="POST" novalidate data-validate<?= donneesServeur($erreurs, $succes) ?>>
                <?= csrf_field() ?>
                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email" required autocomplete="email" data-label="E-mail">

                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" required autocomplete="current-password" data-label="Mot de passe">

                <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
            </form>
            <p class="switch-link"><a href="<?= e(front('mot_de_passe_oublie.php')) ?>">Mot de passe oublié ?</a></p>
            <p class="switch-link">Pas encore de compte ? <a href="<?= e(front('inscription.php')) ?>">S'inscrire</a></p>
        </div>
    </div>
</main>
<?php
require_once __DIR__ . '/partials/footer.php';
require_once __DIR__ . '/partials/scripts.php';
