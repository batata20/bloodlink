<?php
// Boutons de changement de statut d'un centre. Variable attendue : $centreLigne (ligne SQL).
$libellesAction = [
    'validated' => $centreLigne['status'] === 'suspended' ? 'Réactiver' : 'Valider',
    'suspended' => 'Suspendre',
];
?>
<?php foreach (CentreC::transitionsPossibles($centreLigne['status']) as $cible): ?>
<form class="inline-form" method="POST" action="statut_centre.php" data-confirm="<?= e($libellesAction[$cible]) ?> ce centre ?">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $centreLigne['id'] ?>">
    <input type="hidden" name="status" value="<?= e($cible) ?>">
    <button class="btn btn-sm" type="submit"><?= e($libellesAction[$cible]) ?></button>
</form>
<?php endforeach; ?>
