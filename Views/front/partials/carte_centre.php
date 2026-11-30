<?php // Carte d'un centre. Variable attendue : $c (ligne renvoyée par CentreC::rechercherCentres). ?>
<article class="card need-card">
    <div class="badge-blood">+</div>
    <h3><a href="<?= e(front('centre.php?id=' . (int) $c['id'])) ?>"><?= e($c['name']) ?></a></h3>
    <p class="muted">
        <?= e($c['gouvernorat']) ?> · <?= e($c['address']) ?><br>
        Tél. <?= e($c['phone']) ?><br>
        Horaires : <?= e(substr($c['opening_time'], 0, 5)) ?> – <?= e(substr($c['closing_time'], 0, 5)) ?>
    </p>
    <p>
        <span class="badge <?= $c['ouvert'] ? 'badge-validated' : 'badge-suspended' ?>"><?= $c['ouvert'] ? 'Ouvert à cette heure' : 'Fermé à cette heure' ?></span>
        <?php if ($c['distance'] !== null): ?><span class="badge badge-user"><?= e(number_format($c['distance'], 1, ',', ' ')) ?> km</span><?php endif; ?>
    </p>
    <?php if ($c['groupes_compatibles']): ?>
    <p class="muted">Vous pouvez aider : <?= e(implode(', ', $c['groupes_compatibles'])) ?></p>
    <?php endif; ?>
    <p>
        <a class="btn btn-secondary" href="<?= e(front('centre.php?id=' . (int) $c['id'])) ?>">Voir le centre</a>
        <?php if (is_file(__DIR__ . '/../reserver.php')): ?>
        <a class="btn btn-primary" href="<?= e(front('reserver.php?centre=' . (int) $c['id'])) ?>">Réserver</a>
        <?php endif; ?>
    </p>
</article>
