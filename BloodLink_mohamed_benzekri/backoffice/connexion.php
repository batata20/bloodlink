<?php
require_once __DIR__ . '/../includes/init.php';

header('Cache-Control: no-store');
$configure = AuthC::motDePasseConfigure();
$erreurs = [];
if (AuthC::isAuthenticated()) {
    redirect(AuthC::destination());
}
if (!$configure) {
    http_response_code(503);
} elseif (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        $erreurs[] = 'Session expirée. Veuillez réessayer.';
    } elseif (AuthC::secondesBloque() > 0) {
        http_response_code(429);
        $erreurs[] = 'Trop de tentatives. Réessayez dans ' . AuthC::secondesBloque() . ' secondes.';
    } elseif (AuthC::connecter($_POST['email'] ?? null, $_POST['password'] ?? null)) {
        redirect(AuthC::destination());
    } else {
        http_response_code(403);
        $erreurs[] = AuthC::secondesBloque() > 0
            ? 'Trop de tentatives. Réessayez dans ' . AuthC::secondesBloque() . ' secondes.'
            : 'Adresse e-mail ou mot de passe incorrect.';
    }
}
$emailSaisi = isPost() ? (string) ($_POST['email'] ?? '') : '';
$titre = 'Connexion au Back Office | BloodLink';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titre) ?></title>
    <link rel="icon" href="<?= e(asset('img/logo.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="login-page">
    <main class="login-card">
        <div class="login-brand"><img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="40" height="40"> BloodLink Admin</div>
        <h1>Connexion au Back Office</h1>
        <?php if ($configure): ?>
            <?= afficherErreurs($erreurs) ?>
            <form method="POST" autocomplete="on">
                <?= csrf_field() ?>
                <label for="admin_email">Adresse e-mail</label>
                <input type="email" name="email" id="admin_email" value="<?= e($emailSaisi) ?>" autocomplete="username" maxlength="150" required autofocus>
                <label for="admin_password">Mot de passe</label>
                <input type="password" name="password" id="admin_password" autocomplete="current-password" maxlength="72" required>
                <button class="btn btn-primary" type="submit">Se connecter</button>
            </form>
        <?php else: ?>
            <p>Les identifiants administrateur ne sont pas configurés (fichier <code>config.admin.local.php</code>).</p>
        <?php endif; ?>
        <p class="login-back"><a href="<?= e(front('centres.php')) ?>">&larr; Retour au site public</a></p>
    </main>
</body>
</html>
