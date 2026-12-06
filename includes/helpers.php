<?php

function e($valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}

function url(string $chemin): string
{
    return BASE_URL . '/' . ltrim($chemin, '/');
}

/** URL d'une page du Front Office (dossier frontoffice/). */
function front(string $page): string
{
    return url('frontoffice/' . $page);
}

/** URL d'une page du Back Office (dossier backoffice/). */
function back(string $page): string
{
    return url('backoffice/' . $page);
}

/**
 * URL d'une ressource (css, js, img) de l'espace courant : chaque espace possède son propre
 * dossier assets/ (frontoffice/assets ou backoffice/assets).
 */
function asset(string $chemin): string
{
    $espace = defined('ESPACE') && ESPACE === 'back' ? 'backoffice' : 'frontoffice';
    return url($espace . '/assets/' . ltrim($chemin, '/'));
}

function cheminListeGestion(string $entite): string
{
    return $entite === 'centre'
        ? 'backoffice/centres/liste_centres.php'
        : 'backoffice/adresses/liste_adresses.php';
}

function redirect(string $chemin): void
{
    header('Location: ' . url($chemin));
    exit;
}

function isPost(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(AuthC::getCsrfToken()) . '">';
}

function navActive(string $fichier): string
{
    return basename($_SERVER['SCRIPT_NAME'] ?? '') === $fichier ? 'active' : '';
}

function navActiveBack(string $dossier): string
{
    return basename(dirname($_SERVER['SCRIPT_NAME'] ?? '')) === $dossier ? 'active' : '';
}

/**
 * Clé de la page courante du Back Office (atelier template, partie 2 : $currentPage).
 * Pages d'une entité : nom du dossier (ex. 'utilisateurs') ; tableau de bord : 'tableau_de_bord'.
 */
function pageCourante(): string
{
    $dossier = basename(dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    return $dossier === 'backoffice' ? 'tableau_de_bord' : $dossier;
}

function isActive(string $page, string $currentPage): string
{
    return $page === $currentPage ? 'active' : '';
}

function isOpen(array $pages, string $currentPage): string
{
    return in_array($currentPage, $pages, true) ? 'show' : '';
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = [$type, $message];
}

function pullFlash(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    [$type, $message] = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return '<div class="alert alert-' . ($type === 'ok' ? 'success' : 'error') . '">' . e($message) . '</div>';
}

function afficherErreurs(array $erreurs): string
{
    if (!$erreurs) {
        return '';
    }
    $html = '<div class="alert alert-error" role="alert">';
    foreach ($erreurs as $erreur) {
        $html .= '<div>' . e($erreur) . '</div>';
    }
    return $html . '</div>';
}

/**
 * Récupère (et efface) le message flash sous forme de tableau [type, message], ou null.
 * Version « données » de pullFlash() : le rendu est laissé au JavaScript.
 */
function pullFlashData(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return [$flash[0] === 'ok' ? 'ok' : 'error', (string) $flash[1]];
}

/**
 * Attributs HTML transmettant les messages du serveur au JavaScript (assets/js/modules/validation.js).
 * Rien n'est affiché en HTML : validation.js crée les messages d'erreur / de succès.
 * (la CSP interdit les scripts inline, d'où le passage par des attributs data-*)
 */
function donneesServeur(array $erreurs, string $succes = ''): string
{
    $attr = '';
    if ($erreurs) {
        $attr .= ' data-server-errors="' . e(json_encode(array_values($erreurs), JSON_UNESCAPED_UNICODE)) . '"';
    }
    if ($succes !== '') {
        $attr .= ' data-server-success="' . e($succes) . '"';
    }
    return $attr;
}

function labels(): array
{
    return [
        'reservation' => ['pending' => 'En attente', 'confirmed' => 'Confirmée', 'refused' => 'Refusée', 'cancelled' => 'Annulée', 'done' => 'Effectuée'],
        'urgency'     => ['low' => 'Faible', 'medium' => 'Moyen', 'urgent' => 'Urgent'],
        'centre'      => ['pending' => 'En attente', 'validated' => 'Validé', 'suspended' => 'Suspendu', 'banned' => 'Banni'],
        'region'      => array_combine(
            ['grand_tunis', 'nord_est', 'nord_ouest', 'centre_est', 'centre_ouest', 'sud_est', 'sud_ouest'],
            ['Grand Tunis', 'Nord-Est', 'Nord-Ouest', 'Centre-Est', 'Centre-Ouest', 'Sud-Est', 'Sud-Ouest']
        ),
        'tension'     => ['non_couvert' => 'Non couvert', 'critique' => 'Critique', 'tendu' => 'Tendu', 'stable' => 'Stable'],
        'contract'    => ['pending' => 'En attente', 'active' => 'Actif', 'expired' => 'Expiré'],
        'comment'     => ['visible' => 'Visible', 'hidden' => 'Masqué'],
        'role'        => ['user' => 'Donneur', 'centre' => 'Centre', 'admin' => 'Administrateur'],
        'account'     => ['active' => 'Actif', 'disabled' => 'Banni'],
        'blood'       => array_combine(['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'], ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-']),
        // Groupes proposés à un donneur : les 8 groupes + « Je ne sais pas » (stocké : 'unknown').
        // Les besoins des centres, eux, utilisent toujours labels()['blood'] (groupe réel obligatoire).
        'blood_user'  => array_combine(['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'unknown'], ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'Je ne sais pas']),
    ];
}

function badge(string $groupe, ?string $valeur): string
{
    $texte = labels()[$groupe][$valeur] ?? (string) $valeur;
    return '<span class="badge badge-' . e($valeur) . '">' . e($texte) . '</span>';
}

/** Texte d'affichage du groupe sanguin d'un compte : « A+ », « Je ne sais pas » ou « Non renseigné ». */
function groupeSanguinTexte(?string $groupe): string
{
    $groupe = (string) $groupe;
    return $groupe === '' ? 'Non renseigné' : (labels()['blood_user'][$groupe] ?? $groupe);
}

/**
 * Barres de répartition en pourcentage réel (tableau de bord).
 * $donnees : [['label' => ..., 'total' => int, 'pct' => float], ...] (voir DashboardC::repartition()).
 * $libelle : callable qui renvoie le HTML du libellé (à échapper par l'appelant).
 */
function barresPourcentage(array $donnees, callable $libelle, string $unite = ''): string
{
    $somme = array_sum(array_column($donnees, 'total'));
    if ($somme <= 0) {
        return '<p class="muted">Aucune donnée.</p>';
    }
    $html = '';
    foreach ($donnees as $d) {
        $largeur = number_format($d['pct'], 1, '.', '');
        $texte   = number_format($d['pct'], 1, ',', '') . ' %';
        $html .= '<div class="bar-row bar-row-pct"><span>' . $libelle($d['label']) . '</span>'
               . '<div class="bar"><i style="width:' . $largeur . '%"></i></div>'
               . '<b>' . $texte . '</b><small class="muted">' . (int) $d['total'] . '</small></div>';
    }
    return $html . '<p class="muted bar-total">Total : ' . (int) $somme . ($unite !== '' ? ' ' . e($unite) : '') . '</p>';
}

function dateFr(?string $date): string
{
    return $date ? date('d/m/Y', strtotime($date)) : '';
}

function accueilPour(string $role): string
{
    return in_array($role, ['admin', 'centre'], true) ? 'backoffice/tableau_de_bord.php' : 'frontoffice/mon_compte.php';
}

function afficherErreur(int $code): void
{
    $messages = [
        403 => ['Accès refusé', "Vous n'avez pas les droits nécessaires pour voir cette page."],
        404 => ['Page introuvable', "Cette page n'existe pas ou a été déplacée."],
        500 => ['Erreur serveur', "Une erreur est survenue. Vérifiez que la base de données est importée (database/adresse et centre11.sql)."],
    ];
    http_response_code($code);
    [$titreErreur, $texteErreur] = $messages[$code] ?? $messages[500];
    $codeErreur = $code;
    require __DIR__ . '/frontoffice/erreur.php';
    exit;
}
