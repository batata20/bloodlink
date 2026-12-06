<div class="card form-card">
    <h2><?= $mode === 'ajouter' ? 'Ajouter' : 'Modifier' ?> un local</h2>
    <?= afficherErreurs($erreurs) ?>
    <form method="POST" enctype="multipart/form-data" novalidate data-validate>
        <?= csrf_field() ?>

        <label for="f_name">Nom *</label>
        <input type="text" id="f_name" name="name" value="<?= e($val['name'] ?? '') ?>" minlength="3" maxlength="120" required data-label="Nom">

        <label for="f_address">Adresse *</label>
        <input type="text" id="f_address" name="address" value="<?= e($val['address'] ?? '') ?>" minlength="5" maxlength="255" required data-label="Adresse">

        <div class="two-cols">
            <div>
                <label for="f_capacity">Capacité (places) *</label>
                <input type="number" id="f_capacity" name="capacity" value="<?= e($val['capacity'] ?? '') ?>" min="1" max="100000" step="1" required data-label="Capacité">
            </div>
            <div>
                <label for="f_status">Statut *</label>
                <select id="f_status" name="status" required data-label="Statut">
                    <?php foreach (labels()['local'] as $cle => $texte): ?>
                        <option value="<?= e($cle) ?>" <?= ($val['status'] ?? 'available') === $cle ? 'selected' : '' ?>><?= e($texte) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <label for="f_photo">Photo du local (pièce jointe)</label>
        <?php if (!empty($val['photo'])): ?>
            <img class="local-apercu" src="<?= e(url('uploads/locaux/' . $val['photo'])) ?>" alt="Photo actuelle du local">
        <?php endif; ?>
        <input type="file" id="f_photo" name="photo" accept="image/jpeg,image/png,image/webp">
        <p class="form-hint">JPG, PNG ou WEBP, 2 Mo maximum.<?= !empty($val['photo']) ? ' Laissez vide pour conserver la photo actuelle.' : '' ?></p>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Enregistrer</button>
            <a class="btn" href="liste_locaux.php">Annuler</a>
        </div>
    </form>
</div>
