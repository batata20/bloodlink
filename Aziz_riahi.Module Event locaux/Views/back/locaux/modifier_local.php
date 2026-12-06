<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/LocalC.php';

AuthC::requireRole('admin');

$ctrl = new LocalC();
$id = (int) ($_GET['id'] ?? 0);
$row = $ctrl->getLocal($id);
if (!$row) {
    afficherErreur(404);
}

$erreurs = [];
$local = Local::fromArray($row);

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $local = Local::fromArray($_POST);
        $local->setId($id);
        $local->setPhoto($row['photo']);   // on garde l'ancienne photo sauf nouvel envoi
        $erreurs = $ctrl->valider($local);
        if (!$erreurs) {
            [$nouvellePhoto, $erreurPhoto] = $ctrl->televerserPhoto($_FILES['photo'] ?? null);
            if ($erreurPhoto !== null) {
                $erreurs[] = $erreurPhoto;
            } else {
                if ($nouvellePhoto !== null) {
                    $local->setPhoto($nouvellePhoto);
                }
                if ($ctrl->updateLocal($local, $id)) {
                    if ($nouvellePhoto !== null) {
                        $ctrl->supprimerPhoto($row['photo']);
                    }
                    flash('ok', 'Modification enregistrée.');
                    redirect('Views/back/locaux/liste_locaux.php');
                }
                $ctrl->supprimerPhoto($nouvellePhoto);
                $local->setPhoto($row['photo']);
                $erreurs[] = "Enregistrement impossible : ce nom de local existe déjà.";
            }
        }
    }
}

$mode = 'modifier';
$val = $local->toArray();
$titre = 'Modifier un local | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
require __DIR__ . '/_form_local.php';
require_once __DIR__ . '/../partials/fin.php';
