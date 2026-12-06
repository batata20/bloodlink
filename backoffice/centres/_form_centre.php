<div class="card form-card">
    <h2><?= $mode === 'ajouter' ? 'Ajouter' : 'Modifier' ?> un centre</h2>
    <?= afficherErreurs($erreurs) ?>
    <form method="POST" novalidate data-validate data-metier="centre">
        <?= csrf_field() ?>

        <label for="f_name">Nom *</label>
        <input type="text" id="f_name" name="name" value="<?= e($val['name'] ?? '') ?>" maxlength="120" required data-label="Nom">

        <fieldset class="form-section">
            <legend>Adresse liée au centre (relation 1,1)</legend>
            <p class="form-hint">Chaque centre possède sa propre adresse. Elle est créée ou modifiée avec le centre et ne peut pas être partagée.</p>
            <label for="f_adresse_name">Adresse physique (rue / quartier) *</label>
            <input type="text" id="f_adresse_name" name="adresse_name" value="<?= e($adresseVal['name'] ?? '') ?>" minlength="5" maxlength="80" required data-label="Adresse physique">
            <div class="form-row">
                <div>
                    <label for="f_code">Code postal (4 chiffres) *</label>
                    <input type="text" id="f_code" name="code" value="<?= e($adresseVal['code'] ?? '') ?>" maxlength="4" minlength="4" inputmode="numeric" pattern="[0-9]{4}" required data-label="Code postal">
                </div>
                <div>
                    <label for="f_ville_id">Ville / gouvernorat *</label>
                    <select id="f_ville_id" name="ville_id" required data-label="Ville">
                        <option value="">Choisir…</option>
                        <?php foreach ($options['villes'] as $ville): ?>
                        <option value="<?= (int) $ville['id'] ?>" <?= (string) ($adresseVal['ville_id'] ?? '') === (string) $ville['id'] ? 'selected' : '' ?>><?= e($ville['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <label for="f_region">Région *</label>
            <select id="f_region" name="region" required data-label="Région">
                <option value="">Choisir…</option>
                <?php foreach (labels()['region'] as $k => $texte): ?>
                <option value="<?= e($k) ?>" <?= ($adresseVal['region'] ?? '') === $k ? 'selected' : '' ?>><?= e($texte) ?></option>
                <?php endforeach; ?>
            </select>
            <div class="form-row">
                <div>
                    <label for="f_adresse_latitude">Latitude de l'adresse (facultative)</label>
                    <input type="text" inputmode="decimal" id="f_adresse_latitude" name="adresse_latitude" value="<?= e($adresseVal['latitude'] ?? '') ?>" maxlength="12" data-label="Latitude de l'adresse">
                </div>
                <div>
                    <label for="f_adresse_longitude">Longitude de l'adresse (facultative)</label>
                    <input type="text" inputmode="decimal" id="f_adresse_longitude" name="adresse_longitude" value="<?= e($adresseVal['longitude'] ?? '') ?>" maxlength="12" data-label="Longitude de l'adresse">
                </div>
            </div>
        </fieldset>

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
        <small class="form-hint">Le centre est créé « En attente » avec son adresse dans une seule transaction.</small>
        <?php endif; ?>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Enregistrer</button>
            <a class="btn" href="<?= e(url(cheminListeGestion('centre'))) ?>">Annuler</a>
        </div>
    </form>
</div>
