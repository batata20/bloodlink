<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/UserC.php';

AuthC::requireAuth();

$user = (new UserC())->getUser((int) $_SESSION['user_id']);
if (!$user) {
    (new AuthC())->logout();
    redirect('Views/front/connexion.php');
}

$titre = 'Mon compte | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <div class="wrap section">
        <?= pullFlash() ?>
        <h1>Bienvenue, <?= e($user['username']) ?></h1>
        <p>
            <span class="badge badge-user"><?= e($user['email']) ?></span>
            <span class="muted">Membre depuis le <?= e(dateFr($user['created_at'])) ?></span>
        </p>
        <div class="profile-actions">
            <a class="btn btn-primary" href="<?= e(front('modifier_profil.php')) ?>">Modifier mon nom et mon profil</a>
            <a class="btn btn-secondary" href="<?= e(front('changer_mot_de_passe.php')) ?>">Changer mon mot de passe</a>
        </div>
        <p>Téléphone : <strong><?= e($user['phone'] ?: 'non renseigné') ?></strong> ·
           Groupe sanguin : <strong><?= e(groupeSanguinTexte($user['blood_group'])) ?></strong></p>

        <?php require __DIR__ . '/partials/photo_profil_section.php'; ?>
    </div>
</main>
<?php
require_once __DIR__ . '/partials/footer.php';
require_once __DIR__ . '/partials/scripts.php';
