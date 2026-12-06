<?php $estMoi = $moi !== null && (int) $d['user_id'] === $moi; ?>
<?php $argent = ($d['kind'] ?? 'blood') === 'money'; ?>
<article class="card need-card" data-blood="<?= e((string) $d['blood_group']) ?>">
    <div class="badge-blood"><?= $argent ? 'DT' : e($d['blood_group']) ?></div>
    <h3><?= $argent ? e(number_format((float) $d['amount'], 2, ',', ' ')) . ' DT' : (int) $d['quantity'] . ' poche(s)' ?></h3>
    <p><span class="badge badge-kind-<?= e($d['kind']) ?>"><?= e(labels()['donation_kind'][$d['kind']] ?? $d['kind']) ?></span></p>
    <p class="muted">
        <?php if ($estMoi): ?>
            Vous · <?= badge('visibility', $d['visibility']) ?>
        <?php elseif ($d['donneur'] !== null): ?>
            <?= e($d['donneur']) ?><?= $d['telephone'] ? ' · ' . e($d['telephone']) : '' ?>
        <?php else: ?>
            Donneur anonyme
        <?php endif; ?>
        · <?= e(dateFr($d['created_at'])) ?>
    </p>
    <?php if (!empty($d['request_id'])): ?>
        <p class="muted">En réponse à la demande #<?= (int) $d['request_id'] ?> · <?= e($d['demande_sujet'] ?? '') ?></p>
    <?php endif; ?>
    <p class="pre-line"><?= e($d['description']) ?></p>
    <?php if ($estMoi): ?>
        <div class="actions">
            <a class="btn btn-secondary" href="<?= e(front('modifier_don.php?id=' . (int) $d['id'])) ?>">Modifier</a>
            <form class="inline-form" method="POST" action="supprimer_don.php" data-confirm="Supprimer ce don ?">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                <button class="btn btn-outline" type="submit">Supprimer</button>
            </form>
        </div>
    <?php endif; ?>
</article>
