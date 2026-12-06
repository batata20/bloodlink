<?php
require_once __DIR__ . '/../includes/init.php';

if (AuthC::isAuthenticated()) {
    redirect(accueilPour((string) ($_SESSION['role'] ?? '')));
}

$erreurs = [];
$ancien  = ['username' => '', 'email' => '', 'phone' => '', 'blood_group' => ''];
if (isPost()) {
    $erreurs = (new AuthC())->register($_POST);
    $ancien  = ['username' => $_POST['username'] ?? '', 'email' => $_POST['email'] ?? '',
                'phone' => $_POST['phone'] ?? '', 'blood_group' => $_POST['blood_group'] ?? ''];
    if (!$erreurs) {
        redirect('frontoffice/connexion.php?inscrit=1');
    }
}

$titre = 'Inscription | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <div class="auth-wrap">
        <div class="card auth-card">
            <h1>Créer un compte</h1>

            <form method="POST" novalidate data-validate<?= donneesServeur($erreurs) ?>>
                <?= csrf_field() ?>
                <label for="username">Nom d'utilisateur</label>
                <input type="text" id="username" name="username" required minlength="3" maxlength="50"
                       pattern="[A-Za-z0-9_\-]+" data-label="Nom d'utilisateur"
                       data-pattern-message="lettres, chiffres, _ ou - uniquement"
                       value="<?= e($ancien['username']) ?>">

                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email" required data-label="E-mail" value="<?= e($ancien['email']) ?>">

                <label for="phone">Numéro de téléphone</label>
                <input type="tel" id="phone" name="phone" required maxlength="20" autocomplete="tel" placeholder="22 333 444"
                       data-label="Téléphone" value="<?= e($ancien['phone']) ?>">

                <label for="blood_group">Groupe sanguin</label>
                <select id="blood_group" name="blood_group" required data-label="Groupe sanguin">
                    <option value="">Choisir…</option>
                    <?php foreach (labels()['blood_user'] as $valeur => $texte): ?>
                    <option value="<?= e($valeur) ?>" <?= $ancien['blood_group'] === $valeur ? 'selected' : '' ?>><?= e($texte) ?></option>
                    <?php endforeach; ?>
                </select>

                <label for="password">Mot de passe (8 caractères min., une lettre et un chiffre)</label>
                <input type="password" id="password" name="password" required minlength="8" maxlength="72"
                       pattern="(?=.*[A-Za-z])(?=.*[0-9]).{8,72}" data-pattern-message="8 caractères minimum dont une lettre et un chiffre"
                       autocomplete="new-password" data-label="Mot de passe">

                <label for="password_confirm">Confirmer le mot de passe</label>
                <input type="password" id="password_confirm" name="password_confirm" required
                       autocomplete="new-password" data-label="Confirmation" data-match="#password">

                <button type="submit" class="btn btn-primary btn-block">Créer mon compte</button>
            </form>
            <p class="switch-link">Déjà un compte ? <a href="<?= e(front('connexion.php')) ?>">Se connecter</a></p>
        </div>
    </div>
</main>
<?php
require_once __DIR__ . '/partials/footer.php';
require_once __DIR__ . '/partials/scripts.php';
