<?php
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/CentreC.php';
require_once __DIR__ . '/../../controllers/AdresseC.php';

AuthC::requireRole('admin');

$ctrl = new CentreC();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$row = $ctrl->getCentre($id);
if (!$row) {
    afficherErreur(404);
}

$erreurs = [];
$centre = Centre::fromArray($row);

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $centre = Centre::fromArray($_POST);
        $centre->setId($id);
        $centre->setStatus($row['status']); // le statut vient de la base, jamais du formulaire
        $erreurs = $ctrl->valider($centre, $id);
        if (!$erreurs) {
            if ($ctrl->updateCentre($centre, $id)) {
                flash('ok', 'Modification enregistrée.');
                redirect(cheminListeGestion('centre'));
            }
            $erreurs[] = 'Enregistrement impossible.';
        }
    }
}

$mode = 'modifier';
$val = $centre->toArray();
$options = [
    'adresse_id' => (new AdresseC())->options(),
];
$titre = 'Modifier un centre | BloodLink';
require_once __DIR__ . '/../partials/debut.php';
$centreLigne = $row;
?>
<section class="card form-card statut-panel">
    Statut actuel : <?= badge('centre', $row['status']) ?>
    <?php require __DIR__ . '/_actions_statut.php'; ?>
    <?php if (CentreC::elementsManquants($row)): ?>
    <p class="muted">Pour valider, complétez : <?= e(implode(', ', CentreC::elementsManquants($row))) ?>.</p>
    <?php endif; ?>
</section>
<?php
require __DIR__ . '/_form_centre.php';
require_once __DIR__ . '/../partials/fin.php';
