<?php /* Variables attendues : $mode ('ajouter'|'modifier'), $val (tableau), $erreurs */ ?>
<form class="card" method="POST" novalidate data-validate<?= donneesServeur($erreurs) ?>>
    <?= csrf_field() ?>

    <label for="subject">Sujet *</label>
    <input type="text" id="subject" name="subject" value="<?= e($val['subject'] ?? '') ?>" minlength="3" maxlength="150" required data-label="Sujet"
           placeholder="Ex. : Opération urgente à l'hôpital de Sfax">

    <label for="blood_group">Type de sang *</label>
    <select id="blood_group" name="blood_group" required data-label="Type de sang">
        <option value="">Choisir un groupe</option>
        <?php foreach (labels()['blood'] as $g => $texte): ?>
            <option value="<?= e($g) ?>" <?= ($val['blood_group'] ?? '') === $g ? 'selected' : '' ?>><?= e($texte) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="quantity">Quantité (poches) *</label>
    <input type="number" id="quantity" name="quantity" value="<?= e($val['quantity'] ?? '') ?>" min="1" max="20" required data-label="Quantité">

    <?php if ($mode === 'modifier'): ?>
        <label for="status">Statut *</label>
        <select id="status" name="status" required data-label="Statut">
            <?php foreach (labels()['request'] as $cle => $texte): ?>
                <option value="<?= e($cle) ?>" <?= ($val['status'] ?? 'pending') === $cle ? 'selected' : '' ?>><?= e($texte) ?></option>
            <?php endforeach; ?>
        </select>
    <?php endif; ?>

    <label for="situation">Situation et informations *</label>
    <textarea id="situation" name="situation" rows="5" minlength="10" maxlength="1000" required data-label="Situation"
              placeholder="Qui a besoin de sang ? Dans quel hôpital ? Pour quand ? Comment vous contacter ?"><?= e($val['situation'] ?? '') ?></textarea>

    <div class="form-actions">
        <button class="btn btn-primary" type="submit">Enregistrer</button>
        <a class="btn btn-outline" href="<?= e(front('demandes.php')) ?>">Annuler</a>
    </div>
</form>
