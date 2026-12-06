<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/LocalC.php';

AuthC::requireRole('admin');

$ctrl = new LocalC();
$erreurs = [];
$local = new Local();

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $local = Local::fromArray($_POST);
        $local->setId(null);
        $local->setPhoto(null);
        $erreurs = $ctrl->valider($local);
        if (!$erreurs) {
            [$photo, $erreurPhoto] = $ctrl->televerserPhoto($_FILES['photo'] ?? null);
            if ($erreurPhoto !== null) {
                $erreurs[] = $erreurPhoto;
            } else {
                $local->setPhoto($photo);
                if ($ctrl->addLocal($local)) {
                    flash('ok', 'Enregistrement effectué.');
                    redirect('Views/back/locaux/liste_locaux.php');
                }
                $ctrl->supprimerPhoto($photo);
                $local->setPhoto(null);
                $erreurs[] = "Enregistrement impossible : ce local existe déjà.";
            }
        }
    }
}

$mode = 'ajouter';
$val = $local->toArray();
$titre = 'Ajouter un local | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
require __DIR__ . '/_form_local.php';
require_once __DIR__ . '/../partials/fin.php';
