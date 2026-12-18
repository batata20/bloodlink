<link rel="stylesheet" href="<?= e(url('assets/css/module3-sponsors.css')) ?>">
<div class="card form-card bl-sponsor-form">
    <h2><?= $mode === 'ajouter' ? 'Ajouter' : 'Modifier' ?> un sponsor</h2>
    <?= afficherErreurs($erreurs) ?>
    <form method="POST" enctype="multipart/form-data" novalidate data-validate>
        <?= csrf_field() ?>

        <h3>Identité du partenaire</h3>
        <div class="bl-form-grid">
            <div>
                <label for="f_name">Nom de l'entreprise *</label>
                <input type="text" id="f_name" name="name" value="<?= e($val['name'] ?? '') ?>" maxlength="120" required data-label="Nom">
            </div>
            <div>
                <label for="f_sector">Secteur d'activité</label>
                <input type="text" id="f_sector" name="sector" value="<?= e($val['sector'] ?? '') ?>" maxlength="120" placeholder="Santé, transport, commerce…">
            </div>
        </div>

        <label for="f_description">Présentation du sponsor</label>
        <textarea id="f_description" name="description" rows="5" maxlength="2000" placeholder="Présentez l'entreprise et son engagement auprès de BloodLink…"><?= e($val['description'] ?? '') ?></textarea>

        <label for="f_logo">Logo du sponsor</label>
        <div class="bl-logo-upload">
            <?php if ($hasLogo): ?>
                <img class="bl-logo" src="logo_sponsor.php?id=<?= (int) $val['id'] ?>" alt="Logo actuel">
            <?php else: ?>
                <span class="bl-logo bl-logo-placeholder" aria-hidden="true">BL</span>
            <?php endif; ?>
            <div>
                <input type="file" id="f_logo" name="logo" accept="image/png,image/jpeg,image/webp">
                <small class="muted">PNG, JPEG ou WebP · 2 Mo maximum · 2000 × 2000 px.</small>
                <?php if ($hasLogo): ?>
                    <label class="bl-checkbox"><input type="checkbox" name="supprimer_logo" value="1" <?= $supprimerLogo ? 'checked' : '' ?>> Supprimer le logo actuel</label>
                <?php endif; ?>
                <?php if ($erreurs): ?><small class="muted">Après une erreur, sélectionnez à nouveau le fichier si nécessaire.</small><?php endif; ?>
            </div>
        </div>

        <h3>Coordonnées</h3>
        <div class="bl-form-grid">
            <div>
                <label for="f_email">E-mail professionnel *</label>
                <input type="email" id="f_email" name="email" value="<?= e($val['email'] ?? '') ?>" maxlength="150" required data-label="E-mail">
                <small class="muted">Une adresse différente pour chaque sponsor.</small>
            </div>
            <div>
                <label for="f_phone">Téléphone</label>
                <input type="tel" id="f_phone" name="phone" value="<?= e($val['phone'] ?? '') ?>" maxlength="30" data-label="Téléphone">
            </div>
            <div>
                <label for="f_address">Adresse professionnelle (publique)</label>
                <input type="text" id="f_address" name="address" value="<?= e($val['address'] ?? '') ?>" maxlength="255">
            </div>
            <div>
                <label for="f_website">Site web</label>
                <input type="url" id="f_website" name="website" value="<?= e($val['website'] ?? '') ?>" maxlength="255" placeholder="https://exemple.tn" data-label="Site web">
            </div>
        </div>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Enregistrer</button>
            <a class="btn" href="liste_sponsors.php">Annuler</a>
        </div>
    </form>
</div>
