<div class="card form-card">
    <h2>Modifier un don</h2>
    <?= afficherErreurs($erreurs) ?>
    <form method="POST" novalidate data-validate>
        <?= csrf_field() ?>

        <label for="f_kind">Type de don *</label>
        <select id="f_kind" name="kind" required data-kind-select data-label="Type de don">
            <?php foreach (labels()['donation_kind'] as $cle => $texte): ?>
                <option value="<?= e($cle) ?>" <?= ($val['kind'] ?? 'blood') === $cle ? 'selected' : '' ?>><?= e($texte) ?></option>
            <?php endforeach; ?>
        </select>

        <div data-kind-group="blood">
            <label for="f_blood_group">Type de sang *</label>
            <select id="f_blood_group" name="blood_group" required data-label="Type de sang">
                <option value="">Choisir un groupe</option>
                <?php foreach (labels()['blood'] as $g => $texte): ?>
                    <option value="<?= e($g) ?>" <?= ($val['blood_group'] ?? '') === $g ? 'selected' : '' ?>><?= e($texte) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="f_quantity">Quantité (poches) *</label>
            <input type="number" id="f_quantity" name="quantity" value="<?= e($val['quantity'] ?? '') ?>" min="1" max="10" required data-label="Quantité">
        </div>

        <div data-kind-group="money" <?= ($val['kind'] ?? 'blood') === 'money' ? '' : 'hidden' ?>>
            <label for="f_amount">Montant (DT) *</label>
            <input type="number" id="f_amount" name="amount" value="<?= e($val['amount'] ?? '') ?>" min="1" max="1000000" step="0.01" required data-label="Montant" disabled>
        </div>

        <label for="f_description">Description *</label>
        <textarea id="f_description" name="description" rows="4" minlength="5" maxlength="500" required data-label="Description"><?= e($val['description'] ?? '') ?></textarea>

        <label for="f_request_id">Demande associée (facultatif)</label>
        <select id="f_request_id" name="request_id" data-label="Demande associée">
            <option value="">Aucune (don spontané)</option>
            <?php foreach ((new DonationC())->demandesPourSelect() as $r): ?>
                <option value="<?= (int) $r['id'] ?>" <?= (int) ($val['request_id'] ?? 0) === (int) $r['id'] ? 'selected' : '' ?>>#<?= (int) $r['id'] ?> · <?= e($r['subject']) ?> (<?= e($r['blood_group']) ?>)</option>
            <?php endforeach; ?>
        </select>

        <label for="f_visibility">Visibilité *</label>
        <select id="f_visibility" name="visibility" required data-label="Visibilité">
            <?php foreach (labels()['visibility'] as $cle => $texte): ?>
                <option value="<?= e($cle) ?>" <?= ($val['visibility'] ?? 'public') === $cle ? 'selected' : '' ?>><?= e($texte) ?></option>
            <?php endforeach; ?>
        </select>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Enregistrer</button>
            <a class="btn" href="liste_dons.php">Annuler</a>
        </div>
    </form>
</div>
