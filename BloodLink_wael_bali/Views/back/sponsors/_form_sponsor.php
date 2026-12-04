<div class="card form-card">
    <h2><?= $mode === 'ajouter' ? 'Ajouter' : 'Modifier' ?> un sponsor</h2>
    <?= afficherErreurs($erreurs) ?>
    <form method="POST" novalidate data-validate>
        <?= csrf_field() ?>

        <label for="f_name">Nom *</label>
        <input type="text" id="f_name" name="name" value="<?= e($val['name'] ?? '') ?>" maxlength="120" required data-label="Nom">

        <label for="f_email">E-mail</label>
        <input type="email" id="f_email" name="email" value="<?= e($val['email'] ?? '') ?>" maxlength="150" data-label="E-mail">

        <label for="f_phone">Téléphone</label>
        <input type="tel" id="f_phone" name="phone" value="<?= e($val['phone'] ?? '') ?>" maxlength="30" data-label="Téléphone">

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Enregistrer</button>
            <a class="btn" href="liste_sponsors.php">Annuler</a>
        </div>
    </form>
</div>
