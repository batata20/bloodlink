<?php
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/AdresseC.php';

AuthC::requireRole('admin');
$ctrl = new AdresseC();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$centreId = $ctrl->getCentreId($id);
if (!$centreId) {
    flash('error', 'Adresse sans centre associé : vérifiez la cohérence de la base de données.');
    redirect(cheminListeGestion('adresse'));
}
// Toute modification passe par le formulaire du centre pour garder les champs synchronisés.
redirect(url('backoffice/centres/modifier_centre.php?id=' . $centreId));
