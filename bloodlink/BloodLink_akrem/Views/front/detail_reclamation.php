<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/ReclamationC.php';

AuthC::requireRole('user');

$id = (int) ($_GET['id'] ?? 0);
$lignes = (new ReclamationC())->reclamationAvecReponses($id, (int) $_SESSION['user_id']);
if (!$lignes) {
    afficherErreur(404);
}
$reclamation = $lignes[0];

$titre = 'Détail de ma réclamation | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <article class="wrap section narrow">
        <?= pullFlash() ?>
        <p><a href="<?= e(front('reclamations.php')) ?>">← Mes réclamations</a></p>
        <h1><?= e($reclamation['subject']) ?></h1>
        <p class="muted">Déposée le <?= e(dateFr($reclamation['created_at'])) ?> · <?= badge('reclamation', $reclamation['status']) ?></p>
        <div class="card"><p><?= nl2br(e($reclamation['description'])) ?></p></div>
        <?php if ($reclamation['status'] === 'open' && (int) $reclamation['nombre_reponses'] === 0): ?>
            <p><a class="btn btn-secondary" href="<?= e(front('modifier_reclamation.php')) ?>?id=<?= (int) $reclamation['id'] ?>">Modifier ma réclamation</a></p>
        <?php endif; ?>
        <section>
            <h2>Réponses de l'administration</h2>
            <?php $aUneReponse = false; ?>
            <?php foreach ($lignes as $ligne): ?>
                <?php if ($ligne['response_id'] !== null): $aUneReponse = true; ?>
                    <div class="card comment">
                        <strong><?= e($ligne['admin_name']) ?></strong>
                        <span class="muted"><?= e(dateFr($ligne['response_created_at'])) ?></span>
                        <p><?= nl2br(e($ligne['response_content'])) ?></p>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if (!$aUneReponse): ?><p class="muted">Aucune réponse pour le moment.</p><?php endif; ?>
        </section>
    </article>
</main>
<?php
require_once __DIR__ . '/partials/footer.php';
require_once __DIR__ . '/partials/scripts.php';
