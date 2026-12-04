<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/UserC.php';

AuthC::requireAuth();

$user = (new UserC())->getUser((int) $_SESSION['user_id']);
if (!$user) {
    (new AuthC())->logout();
    redirect('Views/front/connexion.php');
}

$erreurs = [];
$ancien  = ['username' => $user['username'], 'email' => $user['email'],
            'phone' => (string) $user['phone'], 'blood_group' => (string) $user['blood_group']];
$donneur = $user['role'] === 'user';
if (isPost()) {
    $ancien   = ['username' => trim($_POST['username'] ?? ''), 'email' => trim($_POST['email'] ?? ''),
                 'phone' => trim($_POST['phone'] ?? ''), 'blood_group' => (string) ($_POST['blood_group'] ?? '')];
    $erreurs  = (new AuthC())->modifierProfil((int) $user['id'], $_POST);
    if (!$erreurs) {
        flash('ok', 'Profil mis à jour.');
        redirect('Views/front/mon_compte.php');
    }
}

$titre = 'Modifier mon profil | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <div class="auth-wrap">
        <div class="card auth-card">
            <h1>Modifier mon profil</h1>

            <form method="POST" novalidate data-validate<?= donneesServeur($erreurs) ?>>
                <?= csrf_field() ?>
                <label for="username">Nom d'utilisateur</label>
                <input type="text" id="username" name="username" required minlength="3" maxlength="50"
                       pattern="[A-Za-z0-9_\-]+" data-label="Nom d'utilisateur"
                       data-pattern-message="lettres, chiffres, _ ou - uniquement"
                       value="<?= e($ancien['username']) ?>">

                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email" required maxlength="150" data-label="E-mail"
                       value="<?= e($ancien['email']) ?>">

                <label for="phone">Numéro de téléphone</label>
                <input type="tel" id="phone" name="phone" <?= $donneur ? 'required' : '' ?> maxlength="20" autocomplete="tel" placeholder="22 333 444"
                       data-label="Téléphone" value="<?= e($ancien['phone']) ?>">

                <label for="blood_group">Groupe sanguin</label>
                <select id="blood_group" name="blood_group" <?= $donneur ? 'required' : '' ?> data-label="Groupe sanguin">
                    <option value="">Choisir…</option>
                    <?php foreach (labels()['blood_user'] as $valeur => $texte): ?>
                    <option value="<?= e($valeur) ?>" <?= $ancien['blood_group'] === $valeur ? 'selected' : '' ?>><?= e($texte) ?></option>
                    <?php endforeach; ?>
                </select>

                <label for="current_password">Mot de passe actuel (pour confirmer)</label>
                <input type="password" id="current_password" name="current_password" required
                       autocomplete="current-password" data-label="Mot de passe actuel">

                <button type="submit" class="btn btn-primary btn-block">Enregistrer</button>
            </form>
            <p class="switch-link"><a href="<?= e(front('mon_compte.php')) ?>">Retour à mon compte</a></p>
        </div>
    </div>
</main>
<?php
require_once __DIR__ . '/partials/footer.php';
require_once __DIR__ . '/partials/scripts.php';
