<?php

ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');

// Cookie de session « Secure » automatiquement dès que le site est servi en HTTPS.
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443');
if ($https) {
    ini_set('session.cookie_secure', '1');
}

$script = str_replace('\\', '/', rawurldecode($_SERVER['SCRIPT_NAME'] ?? ''));
// Racine du projet = ce qui précède /frontoffice/ ou /backoffice/ dans l'URL.
$pos = false;
$espace = 'racine';
foreach (['frontoffice' => 'front', 'backoffice' => 'back'] as $dossierEspace => $code) {
    $p = stripos($script, '/' . $dossierEspace . '/');
    if ($p !== false) {
        $pos = $p;
        $espace = $code;
        break;
    }
}
$base = $pos !== false ? substr($script, 0, $pos) : rtrim(dirname($script), '/\\.');
define('BASE_URL', implode('/', array_map('rawurlencode', explode('/', $base))));
define('ESPACE', $espace); // 'front', 'back' ou 'racine' (portail)

ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_path', BASE_URL === '' ? '/' : BASE_URL . '/');
session_start();

$dureeSession = 1800;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $dureeSession)) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['last_activity'] = time();

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; "
    . "style-src 'self' 'unsafe-inline' https://unpkg.com; "
    . "script-src 'self' 'unsafe-inline' https://unpkg.com; "
    . "img-src 'self' data: https://*.tile.openstreetmap.org https://unpkg.com; "
    . "connect-src 'self' https://*.tile.openstreetmap.org https://nominatim.openstreetmap.org https://router.project-osrm.org; "
    . "form-action 'self'; base-uri 'self'; frame-ancestors 'none'");

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controllers/AuthC.php';
require_once __DIR__ . '/helpers.php';

// Séparation Front / Back : tout le dossier backoffice/ exige la session administrateur,
// sauf la page de connexion.
$vue = $pos === false ? '' : substr($script, $pos);
if (stripos($vue, '/backoffice/') === 0 && strcasecmp($vue, '/backoffice/connexion.php') !== 0) {
    AuthC::requireRole('admin');
}
