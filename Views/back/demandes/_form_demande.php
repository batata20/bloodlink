<div class="card form-card">
    <h2><?= $mode === 'ajouter' ? 'Ajouter' : 'Modifier' ?> une demande de sang</h2>
    <?= afficherErreurs($erreurs) ?>
    <form method="POST" novalidate data-validate>
        <?= csrf_field() ?>

        <label for="f_subject">Sujet *</label>
        <input type="text" id="f_subject" name="subject" value="<?= e($val['subject'] ?? '') ?>" minlength="3" maxlength="150" required data-label="Sujet">

        <label for="f_blood_group">Type de sang *</label>
        <select id="f_blood_group" name="blood_group" required data-label="Type de sang">
            <option value="">Choisir un groupe</option>
            <?php foreach (labels()['blood'] as $g => $texte): ?>
                <option value="<?= e($g) ?>" <?= ($val['blood_group'] ?? '') === $g ? 'selected' : '' ?>><?= e($texte) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="f_quantity">Quantité (poches) *</label>
        <input type="number" id="f_quantity" name="quantity" value="<?= e($val['quantity'] ?? '') ?>" min="1" max="20" required data-label="Quantité">

        <label for="f_status">Statut *</label>
        <select id="f_status" name="status" required data-label="Statut">
            <?php foreach (labels()['request'] as $cle => $texte): ?>
                <option value="<?= e($cle) ?>" <?= ($val['status'] ?? 'pending') === $cle ? 'selected' : '' ?>><?= e($texte) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="f_situation">Situation et informations *</label>
        <textarea id="f_situation" name="situation" rows="5" minlength="10" maxlength="1000" required data-label="Situation"><?= e($val['situation'] ?? '') ?></textarea>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Enregistrer</button>
            <a class="btn" href="liste_demandes.php">Annuler</a>
        </div>
    </form>
</div>
