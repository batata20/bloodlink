<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/SignalementC.php';

AuthC::requireRole('admin');

$ctrl = new SignalementC();
$id = (int) ($_GET['id'] ?? 0);
$comment = $ctrl->commentaire($id);
if (!$comment) {
    afficherErreur(404);
}
$signalements = $ctrl->signalementsDe($id);

$titre = 'Détail des signalements | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
?>
<?= pullFlash() ?>
<div class="card contexte">
    <p class="muted">Article : <strong><?= e($comment['article']) ?></strong> · Statut : <?= badge('comment', $comment['status'] ?? null) ?></p>
    <blockquote><?= nl2br(e($comment['content'])) ?></blockquote>
</div>

<section class="card">
    <h2><?= count($signalements) ?> signalement(s) en attente</h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Signalé par</th><th>Motif</th><th>Précision</th><th>Date</th></tr></thead>
            <tbody>
                <?php foreach ($signalements as $s): ?>
                <tr>
                    <td><?= e($s['reporter']) ?></td>
                    <td><?= e(SignalementC::MOTIFS[$s['reason']] ?? $s['reason']) ?></td>
                    <td><?= e((string) ($s['details'] ?? '—')) ?></td>
                    <td><?= e(dateFr($s['created_at'] ?? null)) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (!$signalements): ?><p class="muted">Aucun signalement en attente pour ce commentaire.</p><?php endif; ?>

    <div class="form-actions">
        <?php if ($signalements): ?>
        <form class="inline-form" method="POST" action="traiter_signalement.php" data-confirm="Conserver ce commentaire (il redevient visible) ?">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $id ?>">
            <input type="hidden" name="decision" value="conserver">
            <button class="btn btn-primary" type="submit">Conserver le commentaire</button>
        </form>
        <form class="inline-form" method="POST" action="traiter_signalement.php" data-confirm="Masquer ce commentaire ?">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $id ?>">
            <input type="hidden" name="decision" value="masquer">
            <button class="btn btn-danger" type="submit">Masquer le commentaire</button>
        </form>
        <?php endif; ?>
        <a class="btn" href="liste_signalements.php">Retour</a>
    </div>
</section>
<?php require_once __DIR__ . '/../partials/fin.php'; ?>
