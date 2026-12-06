<div class="card form-card">
    <h2><?= $mode === 'ajouter' ? 'Ajouter' : 'Modifier' ?> un article</h2>
    <?= afficherErreurs($erreurs) ?>
    <form method="POST" novalidate data-validate>
        <?= csrf_field() ?>

        <label for="f_title">Titre *</label>
        <input type="text" id="f_title" name="title" value="<?= e($val['title'] ?? '') ?>" minlength="5" maxlength="200" required data-label="Titre">

        <label for="f_category_id">Catégorie *</label>
        <select id="f_category_id" name="category_id" required data-label="Catégorie">
            <option value="">Choisir…</option>
            <?php foreach ($options['category_id'] as $o): ?>
            <option value="<?= (int) $o['id'] ?>" <?= (string) ($val['category_id'] ?? '') === (string) $o['id'] ? 'selected' : '' ?>><?= e($o['label']) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="f_content">Contenu *</label>
        <textarea id="f_content" name="content" rows="10" minlength="50" maxlength="10000" required data-label="Contenu" data-counter="#cnt_content"><?= e($val['content'] ?? '') ?></textarea>
        <small id="cnt_content" class="muted"></small>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Enregistrer</button>
            <a class="btn" href="liste_articles.php">Annuler</a>
        </div>
    </form>
</div>
