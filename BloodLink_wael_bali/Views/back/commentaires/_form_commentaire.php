<?php if ($mode === 'modifier'): ?>
<div class="card contexte">
    <p class="muted">Article : <strong><?= e($row['article'] ?? '') ?></strong> · Auteur : <strong><?= e($row['author'] ?? '') ?></strong></p>
</div>
<?php endif; ?>
<div class="card form-card">
    <h2><?= $mode === 'ajouter' ? 'Ajouter' : 'Modifier' ?> un commentaire</h2>
    <?= afficherErreurs($erreurs) ?>
    <form method="POST" novalidate data-validate>
        <?= csrf_field() ?>

        <?php if ($mode === 'ajouter'): ?>
        <label for="f_article_id">Article *</label>
        <select id="f_article_id" name="article_id" required data-label="Article">
            <option value="">Choisir…</option>
            <?php foreach ($options['article_id'] as $o): ?>
            <option value="<?= (int) $o['id'] ?>" <?= (string) ($val['article_id'] ?? '') === (string) $o['id'] ? 'selected' : '' ?>><?= e($o['label']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php endif; ?>

        <label for="f_content">Commentaire *</label>
        <textarea id="f_content" name="content" rows="5" minlength="3" maxlength="1000" required data-label="Commentaire" data-counter="#cnt_content"><?= e($val['content'] ?? '') ?></textarea>
        <small id="cnt_content" class="muted"></small>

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
