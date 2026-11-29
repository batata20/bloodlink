<div class="card contexte">
        <p class="muted">Article : <strong><?= e($row['article'] ?? '') ?></strong> · Auteur : <strong><?= e($row['author'] ?? '') ?></strong></p>
        <blockquote><?= nl2br(e($row['content'] ?? '')) ?></blockquote>
    </div>
<div class="card form-card">
    <h2><?= $mode === 'ajouter' ? 'Ajouter' : 'Modifier' ?> un commentaire</h2>
    <?= afficherErreurs($erreurs) ?>
    <form method="POST" novalidate data-validate>
        <?= csrf_field() ?>

        <label for="f_status">Modération *</label>
        <select id="f_status" name="status" required data-label="Modération">
            <option value="">Choisir…</option>
            <?php foreach (labels()['comment'] as $k => $texte): ?>
            <option value="<?= e($k) ?>" <?= (string) ($val['status'] ?? '') === (string) $k ? 'selected' : '' ?>><?= e($texte) ?></option>
            <?php endforeach; ?>
        </select>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Enregistrer</button>
            <a class="btn" href="liste_commentaires.php">Annuler</a>
        </div>
    </form>
</div>
