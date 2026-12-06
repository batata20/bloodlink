<?php

class AuthC
{
    public static function motDePasseConfigure(): bool
    {
        return self::identifiants() !== null;
    }

    /** Lit config.admin.local.php : ['email' => ..., 'hash' => ...] (ou null si invalide). */
    private static function identifiants(): ?array
    {
        static $cache = false;
        if ($cache === false) {
            $fichier = __DIR__ . '/../config/config.admin.local.php';
            $v = is_file($fichier) ? require $fichier : null;
            $cache = null;
            if (is_array($v) && isset($v['email'], $v['hash']) && is_string($v['email']) && is_string($v['hash'])
                && password_get_info($v['hash'])['algo'] !== null) {
                $cache = ['email' => strtolower(trim($v['email'])), 'hash' => $v['hash']];
            }
        }
        return $cache;
    }

    private static function empreinte(): ?string
    {
        return self::identifiants()['hash'] ?? null;
    }

    /** Anti force brute : 5 essais ratés => blocage de 60 secondes (par session). */
    public static function secondesBloque(): int
    {
        $jusqua = (int) ($_SESSION['login_bloque_jusqua'] ?? 0);
        return max(0, $jusqua - time());
    }

    /** Connexion par adresse e-mail + mot de passe. */
    public static function connecter($email, $motDePasse): bool
    {
        $id = self::identifiants();
        if ($id === null || self::secondesBloque() > 0) {
            return false;
        }
        $emailOk = is_string($email) && strlen($email) <= 150
            && hash_equals($id['email'], strtolower(trim($email)));
        $mdpOk = is_string($motDePasse) && strlen($motDePasse) <= 72
            && password_verify($motDePasse, $id['hash']);
        if (!$emailOk || !$mdpOk) {
            $_SESSION['login_echecs'] = (int) ($_SESSION['login_echecs'] ?? 0) + 1;
            if ($_SESSION['login_echecs'] >= 5) {
                $_SESSION['login_bloque_jusqua'] = time() + 60;
                $_SESSION['login_echecs'] = 0;
            }
            usleep(350000);
            return false;
        }

        session_regenerate_id(true);
        unset($_SESSION['csrf_token'], $_SESSION['login_echecs'], $_SESSION['login_bloque_jusqua']);
        $_SESSION['admin_password_id'] = hash('sha256', $id['hash']);
        $_SESSION['admin_email'] = $id['email'];
        return true;
    }

    public static function deconnecter(): void
    {
        unset($_SESSION['admin_password_id'], $_SESSION['admin_email'], $_SESSION['admin_retour'], $_SESSION['csrf_token']);
        session_regenerate_id(true);
    }

    public static function isAuthenticated(): bool
    {
        $empreinte = self::empreinte();
        return $empreinte !== null && isset($_SESSION['admin_password_id'])
            && hash_equals(hash('sha256', $empreinte), $_SESSION['admin_password_id']);
    }

    public static function hasRole($role): bool
    {
        return $role === 'admin' && self::isAuthenticated();
    }

    public static function requireAuth(): void
    {
        // L'accès administrateur local ne crée pas de compte donneur.
        afficherErreur(404);
    }

    public static function requireStaff(): void
    {
        self::requireRole('admin');
    }

    public static function requireRole($role): void
    {
        header('Cache-Control: no-store');
        if ($role !== 'admin') {
            afficherErreur(403);
        }
        if (!self::isAuthenticated()) {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
                $page = $_SERVER['SCRIPT_NAME'] ?? '';
                if (preg_match('~/(backoffice/(?:[a-z_]+/)?[a-z_]+\.php)$~i', $page, $m)) {
                    $query = $_SERVER['QUERY_STRING'] ?? '';
                    $_SESSION['admin_retour'] = $m[1] . ($query !== '' ? '?' . str_replace(["\r", "\n"], '', $query) : '');
                }
            }
            redirect('backoffice/connexion.php');
        }
    }

    public static function destination(): string
    {
        $page = $_SESSION['admin_retour'] ?? 'backoffice/centres/liste_centres.php';
        unset($_SESSION['admin_retour']);
        return $page;
    }

    public static function centreScope($strict = true) { return null; }

    public static function getCsrfToken()
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function validCsrf($token)
    {
        return is_string($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}
