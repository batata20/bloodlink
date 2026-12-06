<?php
// Format attendu par <input type="datetime-local"> : 2026-12-24T09:30
$dateInput = function ($valeur) {
    return $valeur !== '' && strtotime((string) $valeur) !== false ? date('Y-m-d\TH:i', strtotime((string) $valeur)) : '';
};
?>
<div class="card form-card">
    <h2><?= $mode === 'ajouter' ? 'Ajouter' : 'Modifier' ?> un événement</h2>
    <?= afficherErreurs($erreurs) ?>
    <form method="POST" novalidate data-validate>
        <?= csrf_field() ?>

        <label for="f_title">Titre *</label>
        <input type="text" id="f_title" name="title" value="<?= e($val['title'] ?? '') ?>" minlength="3" maxlength="150" required data-label="Titre">

        <label for="f_type">Type d'événement *</label>
        <select id="f_type" name="type" required data-label="Type">
            <option value="">-- Choisir --</option>
            <?php foreach (labels()['evenement_type'] as $cle => $texte): ?>
                <option value="<?= e($cle) ?>" <?= ($val['type'] ?? '') === $cle ? 'selected' : '' ?>><?= e($texte) ?></option>
            <?php endforeach; ?>
        </select>

        <div class="two-cols">
            <div>
                <label for="f_start">Date de début *</label>
                <input type="datetime-local" id="f_start" name="start_date" value="<?= e($dateInput($val['start_date'] ?? '')) ?>" required data-label="Date de début">
            </div>
            <div>
                <label for="f_end">Date de fin *</label>
                <input type="datetime-local" id="f_end" name="end_date" value="<?= e($dateInput($val['end_date'] ?? '')) ?>" required data-label="Date de fin">
            </div>
        </div>

        <label for="f_rep">Représentant *</label>
        <input type="text" id="f_rep" name="representative" value="<?= e($val['representative'] ?? '') ?>" minlength="3" maxlength="120" required data-label="Représentant">

        <label for="f_local">Local *</label>
        <select id="f_local" name="local_id" required data-label="Local">
            <option value="">-- Choisir un local --</option>
            <?php foreach ($options as $o): ?>
                <option value="<?= (int) $o['id'] ?>" <?= (string) ($val['local_id'] ?? '') === (string) $o['id'] ? 'selected' : '' ?>>
                    <?= e($o['name']) ?> — <?= e($o['address']) ?><?= $o['status'] === 'full' ? ' (COMPLET)' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p class="form-hint">Le local n'existe pas encore ? <a href="<?= e(back('locaux/ajouter_local.php')) ?>">Ajouter un local</a>.</p>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Enregistrer</button>
            <a class="btn" href="liste_evenements.php">Annuler</a>
        </div>
    </form>
</div>
