<?php
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../Controllers/ReclamationC.php';

AuthC::requireRole('user');

$lignes = (new ReclamationC())->reclamationsUtilisateur((int) $_SESSION['user_id']);
$titre = 'Mes réclamations | BloodLink';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/spinner.php';
require_once __DIR__ . '/partials/navbar.php';
?>
<main class="site-main">
    <div class="wrap section">
        <?= pullFlash() ?>
        <div class="profile-actions">
            <h1>Mes réclamations</h1>
            <a class="btn btn-primary" href="<?= e(front('ajouter_reclamation.php')) ?>">Déposer une réclamation</a>
        </div>
        <?php if (!$lignes): ?>
            <p class="muted">Vous n'avez pas encore déposé de réclamation.</p>
        <?php else: ?>
            <div class="table-scroll">
                <table>
                    <thead><tr><th>Sujet</th><th>Date</th><th>Statut</th><th>Réponses</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($lignes as $ligne): ?>
                        <tr>
                            <td><?= e($ligne['subject']) ?></td>
                            <td><?= e(dateFr($ligne['created_at'])) ?></td>
                            <td><?= badge('reclamation', $ligne['status']) ?></td>
                            <td><?= (int) $ligne['nombre_reponses'] ?></td>
                            <td><a class="btn btn-secondary" href="<?= e(front('detail_reclamation.php')) ?>?id=<?= (int) $ligne['id'] ?>">Consulter</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php
require_once __DIR__ . '/partials/footer.php';
require_once __DIR__ . '/partials/scripts.php';
