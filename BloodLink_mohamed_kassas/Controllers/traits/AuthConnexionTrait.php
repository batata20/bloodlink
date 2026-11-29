<?php

/**
 * AuthC : connexion et déconnexion (login / logout). Tâche : sign in.
 */
trait AuthConnexionTrait
{
    public function login(array $post)
    {
        if (!self::validCsrf($post['csrf_token'] ?? null)) {
            return ['Jeton de sécurité invalide. Veuillez réessayer.'];
        }

        $email    = trim($post['email'] ?? '');
        $password = $post['password'] ?? '';
        if ($email === '' || $password === '') {
            return ['Veuillez saisir votre e-mail et votre mot de passe.'];
        }

        $uc = new UserC();
        $ip = self::ip();

        if ($uc->nbEchecsRecents($email, $ip, self::FENETRE_MIN) >= self::MAX_ECHECS) {
            return ['Trop de tentatives échouées. Réessayez dans ' . self::FENETRE_MIN . ' minutes.'];
        }

        $user = $uc->findByEmail($email);

        if (!$user) {
            password_verify($password, self::HACHAGE_FACTICE);
        }
        // Message volontairement générique (on ne révèle jamais si l'e-mail existe).
        if (!$user || !password_verify($password, $user['password'])) {
            $uc->enregistrerEchec($email, $ip);
            return ['E-mail ou mot de passe incorrect.'];
        }
        if ((int) ($user['is_active'] ?? 1) !== 1) {
            return ["Ce compte est banni. Contactez l'administrateur."];
        }

        $uc->effacerEchecs($email, $ip);
        session_regenerate_id(true);

        $_SESSION['user_id']       = (int) $user['id'];
        $_SESSION['username']      = $user['username'];
        $_SESSION['role']          = $user['role'];
        $_SESSION['last_activity'] = time();
        return [];
    }

    public function logout()
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }
}
