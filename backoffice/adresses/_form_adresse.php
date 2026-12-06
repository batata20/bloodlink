<div class="card form-card">
    <h2><?= $mode === 'ajouter' ? 'Ajouter' : 'Modifier' ?> une adresse</h2>
    <?= afficherErreurs($erreurs) ?>
    <form method="POST" novalidate data-validate data-metier="adresse">
        <?= csrf_field() ?>

        <label for="f_name">Adresse physique (rue / quartier) *</label>
        <input type="text" id="f_name" name="name" value="<?= e($val['name'] ?? '') ?>" maxlength="80" required data-label="Nom">

        <div class="form-row">
            <div>
                <label for="f_code">Code postal (4 chiffres) *</label>
                <input type="text" id="f_code" name="code" value="<?= e($val['code'] ?? '') ?>" maxlength="4" minlength="4" inputmode="numeric" pattern="[0-9]{4}" required data-label="Code" placeholder="1008">
            </div>
            <div>
                <label for="f_ville_id">Ville / gouvernorat *</label>
                <select id="f_ville_id" name="ville_id" required data-label="Ville">
                    <option value="">Choisir…</option>
                    <?php foreach ((new AdresseC())->optionsVilles() as $ville): ?>
                    <option value="<?= (int) $ville['id'] ?>" <?= (string) ($val['ville_id'] ?? '') === (string) $ville['id'] ? 'selected' : '' ?>><?= e($ville['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <label for="f_region">Région *</label>
                <select id="f_region" name="region" required data-label="Région">
                    <option value="">Choisir…</option>
                    <?php foreach (labels()['region'] as $k => $texte): ?>
                    <option value="<?= e($k) ?>" <?= ($val['region'] ?? '') === $k ? 'selected' : '' ?>><?= e($texte) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div>
                <label for="f_latitude">Latitude du chef-lieu</label>
                <input type="text" inputmode="decimal" id="f_latitude" name="latitude" value="<?= e($val['latitude'] ?? '') ?>" maxlength="12" data-label="Latitude" placeholder="36.8065">
            </div>
            <div>
                <label for="f_longitude">Longitude du chef-lieu</label>
                <input type="text" inputmode="decimal" id="f_longitude" name="longitude" value="<?= e($val['longitude'] ?? '') ?>" maxlength="12" data-label="Longitude" placeholder="10.1815">
            </div>
        </div>
        <small class="form-hint">Facultatif : sert à proposer les centres les plus proches quand cette adresse n'en a aucun.</small>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Enregistrer</button>
            <a class="btn" href="<?= e(url(cheminListeGestion('adresse'))) ?>">Annuler</a>
        </div>
    </form>
</div>
