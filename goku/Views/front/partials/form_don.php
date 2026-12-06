<?php /* Variables attendues : $val (tableau), $erreurs */ ?>
<form class="card" method="POST" novalidate data-validate<?= donneesServeur($erreurs) ?>>
    <?= csrf_field() ?>

    <label for="kind">Je souhaite donner *</label>
    <select id="kind" name="kind" required data-kind-select data-label="Type de don">
        <?php foreach (labels()['donation_kind'] as $cle => $texte): ?>
            <option value="<?= e($cle) ?>" <?= ($val['kind'] ?? 'blood') === $cle ? 'selected' : '' ?>><?= e($texte) ?></option>
        <?php endforeach; ?>
    </select>

    <div data-kind-group="blood">
        <label for="blood_group">Type de sang *</label>
        <select id="blood_group" name="blood_group" required data-label="Type de sang">
            <option value="">Choisir un groupe</option>
            <?php foreach (labels()['blood'] as $g => $texte): ?>
                <option value="<?= e($g) ?>" <?= ($val['blood_group'] ?? '') === $g ? 'selected' : '' ?>><?= e($texte) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="quantity">Quantité (poches) *</label>
        <input type="number" id="quantity" name="quantity" value="<?= e($val['quantity'] ?? '') ?>" min="1" max="10" required data-label="Quantité">
    </div>

    <div data-kind-group="money" <?= ($val['kind'] ?? 'blood') === 'money' ? '' : 'hidden' ?>>
        <label for="amount">Montant (DT) *</label>
        <input type="number" id="amount" name="amount" value="<?= e($val['amount'] ?? '') ?>" min="1" max="1000000" step="0.01" required data-label="Montant" disabled>
    </div>

    <label for="description">Description *</label>
    <textarea id="description" name="description" rows="4" minlength="5" maxlength="500" required data-label="Description"
              placeholder="Disponibilités, ville, motivation..."><?= e($val['description'] ?? '') ?></textarea>

    <label for="request_id">Demande associée (facultatif)</label>
    <select id="request_id" name="request_id" data-label="Demande associée">
        <option value="">Aucune (don spontané)</option>
        <?php foreach ((new DonationC())->demandesPourSelect() as $r): ?>
            <option value="<?= (int) $r['id'] ?>" <?= (int) ($val['request_id'] ?? 0) === (int) $r['id'] ? 'selected' : '' ?>>#<?= (int) $r['id'] ?> · <?= e($r['subject']) ?> (<?= e($r['blood_group']) ?>)</option>
        <?php endforeach; ?>
    </select>

    <label for="visibility">Visibilité de mes informations *</label>
    <select id="visibility" name="visibility" required data-label="Visibilité">
        <option value="public" <?= ($val['visibility'] ?? 'public') === 'public' ? 'selected' : '' ?>>Afficher mon nom et mon téléphone</option>
        <option value="private" <?= ($val['visibility'] ?? 'public') === 'private' ? 'selected' : '' ?>>Rester anonyme (don affiché sans mes informations)</option>
    </select>
    <small class="form-hint">Vous pouvez changer ce choix à tout moment en modifiant votre don.</small>

    <div class="form-actions">
        <button class="btn btn-primary" type="submit">Enregistrer</button>
        <a class="btn btn-outline" href="<?= e(front('dons.php')) ?>">Annuler</a>
    </div>
</form>
