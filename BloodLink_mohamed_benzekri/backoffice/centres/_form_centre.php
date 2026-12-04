<div class="card form-card">
    <h2><?= $mode === 'ajouter' ? 'Ajouter' : 'Modifier' ?> un centre</h2>
    <?= afficherErreurs($erreurs) ?>
    <form method="POST" novalidate data-validate data-metier="centre">
        <?= csrf_field() ?>

        <label for="f_name">Nom *</label>
        <input type="text" id="f_name" name="name" value="<?= e($val['name'] ?? '') ?>" maxlength="120" required data-label="Nom">

        <label for="f_adresse_id">Adresse *</label>
        <select id="f_adresse_id" name="adresse_id" required data-label="Adresse">
            <option value="">Choisir…</option>
            <?php foreach ($options['adresse_id'] as $o): ?>
            <option value="<?= (int) $o['id'] ?>" <?= (string) ($val['adresse_id'] ?? '') === (string) $o['id'] ? 'selected' : '' ?>><?= e($o['label']) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="f_address">Adresse précise *</label>
        <input type="text" id="f_address" name="address" value="<?= e($val['address'] ?? '') ?>" maxlength="255" required data-label="Adresse">

        <label for="f_postal_code">Code postal tunisien *</label>
        <input type="text" inputmode="numeric" pattern="[0-9]{4}" id="f_postal_code" name="postal_code" value="<?= e($val['postal_code'] ?? '') ?>" maxlength="4" minlength="4" required data-label="Code postal" placeholder="Ex. 2013">

        <div class="form-row">
            <div>
                <label for="f_phone">Téléphone *</label>
                <input type="tel" id="f_phone" name="phone" value="<?= e($val['phone'] ?? '') ?>" maxlength="20" required data-label="Téléphone" placeholder="71 234 567">
            </div>
            <div>
                <label for="f_email">E-mail (facultatif)</label>
                <input type="email" id="f_email" name="email" value="<?= e($val['email'] ?? '') ?>" maxlength="150" data-label="E-mail">
            </div>
        </div>

        <label for="f_capacity">Capacité (donneurs par jour) *</label>
        <input type="number" id="f_capacity" name="capacity" value="<?= e($val['capacity'] ?? '') ?>" min="1" max="500" step="1" required data-label="Capacité">

        <div class="form-row">
            <div>
                <label for="f_opening_time">Ouverture *</label>
                <input type="time" id="f_opening_time" name="opening_time" value="<?= e($val['opening_time'] ?? '') ?>" required data-label="Ouverture">
            </div>
            <div>
                <label for="f_closing_time">Fermeture *</label>
                <input type="time" id="f_closing_time" name="closing_time" value="<?= e($val['closing_time'] ?? '') ?>" required data-label="Fermeture">
            </div>
        </div>

        <div class="form-row">
            <div>
                <label for="f_latitude">Latitude (facultative, pour la carte)</label>
                <input type="text" inputmode="decimal" id="f_latitude" name="latitude" value="<?= e($val['latitude'] ?? '') ?>" maxlength="12" data-label="Latitude" placeholder="36.8002">
            </div>
            <div>
                <label for="f_longitude">Longitude (facultative, pour la carte)</label>
                <input type="text" inputmode="decimal" id="f_longitude" name="longitude" value="<?= e($val['longitude'] ?? '') ?>" maxlength="12" data-label="Longitude" placeholder="10.1620">
            </div>
        </div>
        <?php if ($mode === 'ajouter'): ?>
        <small class="form-hint">Le centre est créé « En attente ». Vous pourrez le valider lorsque son adresse, son code postal et son téléphone auront été vérifiés. Les coordonnées GPS restent facultatives.</small>
        <?php endif; ?>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Enregistrer</button>
            <a class="btn" href="<?= e(url(cheminListeGestion('centre'))) ?>">Annuler</a>
        </div>
    </form>
</div>
