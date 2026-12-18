<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/SponsorC.php';

AuthC::requireRole('admin');
$ctrl = new SponsorC();
$id = (int) ($_GET['id'] ?? 0);
$row = $ctrl->getSponsor($id);
if (!$row) {
    afficherErreur(404);
}

$erreurs = [];
$sponsor = Sponsor::fromArray($row);
$hasLogo = !empty($row['has_logo']);
$supprimerLogo = false;

if (isPost()) {
    if (!AuthC::validCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Si vous avez envoyé une image, vérifiez aussi sa taille.';
    } else {
        $sponsor = Sponsor::fromArray($_POST);
        $sponsor->setId($id);
        $erreurs = $ctrl->valider($sponsor);
        $supprimerLogo = ($_POST['supprimer_logo'] ?? '') === '1';
        $logo = null;
        try {
            $logo = $ctrl->lireLogo($_FILES['logo'] ?? []);
        } catch (InvalidArgumentException $e) {
            $erreurs[] = $e->getMessage();
        }
        if ($logo !== null && $supprimerLogo) {
            $erreurs[] = 'Logo : choisissez soit son remplacement, soit sa suppression.';
        }
        if (!$erreurs) {
            if ($ctrl->updateSponsor($sponsor, $id, $logo, $supprimerLogo)) {
                flash('ok', 'Sponsor modifié.');
                redirect('Views/back/sponsors/liste_sponsors.php');
            }
            $erreurs[] = $ctrl->getDerniereErreur();
        }
    }
}

$mode = 'modifier';
$val = $sponsor->toArray();
$titre = 'Modifier un sponsor | BloodLink Admin';
require_once __DIR__ . '/../partials/debut.php';
require __DIR__ . '/_form_sponsor.php';
require_once __DIR__ . '/../partials/fin.php';
