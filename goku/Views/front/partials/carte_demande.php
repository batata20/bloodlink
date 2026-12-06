<article class="card need-card" data-blood="<?= e($d['blood_group']) ?>">
    <div class="badge-blood"><?= e($d['blood_group']) ?></div>
    <h3><?= e($d['subject']) ?></h3>
    <p class="muted"><?= (int) $d['quantity'] ?> poche(s) · par <?= e($d['demandeur']) ?> · <?= e(dateFr($d['created_at'])) ?></p>
    <p><?= badge('request', $d['status']) ?></p>
    <p class="pre-line"><?= e($d['situation']) ?></p>
    <?php if ($moi !== null && (int) $d['user_id'] === $moi): ?>
        <div class="actions">
            <a class="btn btn-secondary" href="<?= e(front('modifier_demande.php?id=' . (int) $d['id'])) ?>">Modifier</a>
            <form class="inline-form" method="POST" action="supprimer_demande.php" data-confirm="Supprimer cette demande ?">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                <button class="btn btn-outline" type="submit">Supprimer</button>
            </form>
        </div>
    <?php endif; ?>
</article>
