<?php

/**
 * VERSION SIMPLIFIÉE pour la démonstration du module 2 SEUL.
 * L'authentification et les rôles appartiennent au module « Utilisateurs » du projet complet :
 * ici, aucune connexion n'est demandée. Seule la protection CSRF des formulaires est réelle.
 * NE PAS mettre cette version en ligne, et ne pas la copier dans le projet complet.
 */
class AuthC
{
    public static function isAuthenticated() { return false; }
    public static function hasRole($role) { return false; }
    public static function requireAuth() {}
    public static function requireStaff() {}
    public static function requireRole($role) {}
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
