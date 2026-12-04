<?php
/**
 * Formulaire commun « ajouter / modifier un utilisateur » (rendu via Controller::renderBack()).
 * Variables : $mode ('ajouter'|'modifier'), $val (array), $options (array), $erreurs (array),
 *             $estMoi (bool : l'administrateur modifie son propre compte)
 */
$estMoi = $estMoi ?? false;
$ajout  = $mode === 'ajouter';
?>
<div class="card form-card">
    <h2><?= $ajout ? 'Ajouter' : 'Modifier' ?> un utilisateur</h2>
    <?= afficherErreurs($erreurs) ?>
    <form method="POST" novalidate data-validate autocomplete="off">
        <?= csrf_field() ?>

        <label for="f_username">Nom d'utilisateur *</label>
        <input type="text" id="f_username" name="username" required minlength="3" maxlength="50"
               pattern="[A-Za-z0-9_\-]+" data-label="Nom d'utilisateur"
               data-pattern-message="lettres, chiffres, _ ou - uniquement"
               value="<?= e($val['username'] ?? '') ?>">

        <label for="f_email">Adresse e-mail *</label>
        <input type="email" id="f_email" name="email" required maxlength="150" data-label="E-mail"
               value="<?= e($val['email'] ?? '') ?>">

        <label for="f_password">Mot de passe <?= $ajout ? '*' : '(laisser vide pour ne pas le changer)' ?></label>
        <input type="password" id="f_password" name="password" <?= $ajout ? 'required' : '' ?> minlength="8" maxlength="72"
               pattern="(?=.*[A-Za-z])(?=.*[0-9]).{8,72}" data-label="Mot de passe"
               data-pattern-message="8 caractères minimum dont une lettre et un chiffre"
               autocomplete="new-password">

        <label for="f_password_confirm">Confirmer le mot de passe <?= $ajout ? '*' : '' ?></label>
        <input type="password" id="f_password_confirm" name="password_confirm" <?= $ajout ? 'required' : '' ?>
               data-label="Confirmation" data-match="#f_password" autocomplete="new-password">

        <label for="f_role">Rôle *</label>
        <select id="f_role" name="role" required data-label="Rôle">
            <option value="">Choisir…</option>
            <?php foreach (labels()['role'] as $k => $texte): ?>
            <option value="<?= e($k) ?>" <?= (string) ($val['role'] ?? '') === (string) $k ? 'selected' : '' ?>><?= e($texte) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="f_centre_id">Centre rattaché (obligatoire pour un compte « centre »)</label>
        <select id="f_centre_id" name="centre_id" data-label="Centre rattaché">
            <option value="">— Aucun —</option>
            <?php foreach ($options['centre_id'] as $o): ?>
            <option value="<?= (int) $o['id'] ?>" <?= (string) ($val['centre_id'] ?? '') === (string) $o['id'] ? 'selected' : '' ?>><?= e($o['label']) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="f_is_active">Statut du compte *</label>
        <select id="f_is_active" name="is_active" required data-label="Statut">
            <option value="1" <?= (string) ($val['is_active'] ?? '1') === '1' ? 'selected' : '' ?>>Actif</option>
            <option value="0" <?= (string) ($val['is_active'] ?? '1') === '0' ? 'selected' : '' ?>>Banni (connexion impossible)</option>
        </select>
        <?php if ($estMoi): ?>
            <small class="muted">Vous modifiez votre propre compte : votre rôle et votre statut ne peuvent pas être réduits ici.</small>
        <?php endif; ?>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Enregistrer</button>
            <a class="btn" href="liste_utilisateurs.php">Annuler</a>
        </div>
    </form>
</div>
