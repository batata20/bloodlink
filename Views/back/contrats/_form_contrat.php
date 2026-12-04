<div class="card form-card">
    <h2><?= $mode === 'ajouter' ? 'Ajouter' : 'Modifier' ?> un contrat</h2>
    <?= afficherErreurs($erreurs) ?>
    <form method="POST" novalidate data-validate>
        <?= csrf_field() ?>

        <label for="f_reference">Référence *</label>
        <input type="text" id="f_reference" name="reference" value="<?= e($val['reference'] ?? '') ?>" maxlength="40" required data-label="Référence">

        <label for="f_sponsor_id">Sponsor (1 contrat par sponsor) *</label>
        <select id="f_sponsor_id" name="sponsor_id" required data-label="Sponsor">
            <option value="">Choisir…</option>
            <?php foreach ($options['sponsor_id'] as $o): ?>
            <option value="<?= (int) $o['id'] ?>" <?= (string) ($val['sponsor_id'] ?? '') === (string) $o['id'] ? 'selected' : '' ?>><?= e($o['label']) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="f_start_date">Date de début *</label>
        <input type="date" id="f_start_date" name="start_date" value="<?= e($val['start_date'] ?? '') ?>" required data-label="Date de début">

        <label for="f_end_date">Date de fin *</label>
        <input type="date" id="f_end_date" name="end_date" value="<?= e($val['end_date'] ?? '') ?>" required data-label="Date de fin">

        <label for="f_amount">Montant (DT) *</label>
        <input type="number" id="f_amount" name="amount" value="<?= e($val['amount'] ?? '') ?>" min="0" max="99999999.99" step="0.01" required data-label="Montant">

        <p class="muted">Un contrat actif doit couvrir la date du jour. Les contrats expirés sont exclus du Front Office.</p>
        <label for="f_status">Statut *</label>
        <select id="f_status" name="status" required data-label="Statut">
            <option value="">Choisir…</option>
            <?php foreach (labels()['contract'] as $k => $texte): ?>
            <option value="<?= e($k) ?>" <?= (string) ($val['status'] ?? '') === (string) $k ? 'selected' : '' ?>><?= e($texte) ?></option>
            <?php endforeach; ?>
        </select>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Enregistrer</button>
            <a class="btn" href="liste_contrats.php">Annuler</a>
        </div>
    </form>
</div>
