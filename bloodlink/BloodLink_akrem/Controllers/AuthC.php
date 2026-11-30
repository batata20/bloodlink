<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/User.php';
require_once __DIR__ . '/UserC.php';
require_once __DIR__ . '/traits/AuthConnexionTrait.php';
require_once __DIR__ . '/traits/AuthProfilTrait.php';
require_once __DIR__ . '/traits/AuthReinitTrait.php';

class AuthC
{
    // Fonctionnalités réparties dans Controllers/traits/ (un fichier par fonctionnalité).
    use AuthConnexionTrait, AuthProfilTrait, AuthReinitTrait;

    /** Au-delà de MAX_ECHECS échecs en FENETRE_MIN minutes (même e-mail, même IP), la connexion est bloquée. */
    private const MAX_ECHECS = 5;
    private const FENETRE_MIN = 15;
    /** Hachage factice : évite qu'un e-mail inconnu réponde plus vite qu'un e-mail connu. */
    private const HACHAGE_FACTICE = '$2y$10$r.F8KovIQBFE5SGtYiawhe1D.EY0Ssk/pRcZSnfIIFkw7uCSwza1q';

    private static $synchronise = false;

    public static function isAuthenticated()
    {
        return !empty($_SESSION['user_id']);
    }

    public static function hasRole($role)
    {
        return self::isAuthenticated() && ($_SESSION['role'] ?? null) === $role;
    }

    /**
     * Relit le compte en base à chaque requête protégée (une fois par requête) :
     * un compte supprimé ou désactivé est déconnecté, un changement de rôle est appliqué
     * immédiatement. Le rôle n'est donc plus « figé » à la connexion.
     */
    private static function synchroniserSession()
    {
        if (self::$synchronise) {
            return;
        }
        self::$synchronise = true;
        $ligne = (new UserC())->getUser((int) $_SESSION['user_id']);
        if (!$ligne) {
            self::revoquer("Votre compte n'existe plus.");
        }
        if ((int) ($ligne['is_active'] ?? 1) !== 1) {
            self::revoquer("Votre compte a été banni. Contactez l'administrateur.");
        }
        $_SESSION['role'] = $ligne['role'];
        $_SESSION['username'] = $ligne['username'];
    }

    private static function revoquer($message)
    {
        unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['role']);
        session_regenerate_id(true);
        flash('error', $message);
        redirect('Views/front/connexion.php');
    }

    public static function requireAuth()
    {
        if (!self::isAuthenticated()) {
            redirect('Views/front/connexion.php');
        }
        self::synchroniserSession();
    }

    public static function requireStaff()
    {
        self::requireAuth();
        if (!in_array($_SESSION['role'] ?? '', ['admin', 'centre'], true)) {
            afficherErreur(403);
        }
    }

    public static function requireRole($role)
    {
        self::requireAuth();
        if (($_SESSION['role'] ?? null) !== $role) {
            afficherErreur(403);
        }
    }

    public static function centreScope($strict = true)
    {
        if (!self::hasRole('centre')) {
            return null;
        }
        $centreId = (new UserC())->getCentreId((int) $_SESSION['user_id']);
        if ($centreId === null && $strict) {
            flash('error', "Votre compte n'est rattaché à aucun centre. Contactez l'administrateur.");
            redirect('Views/back/tableau_de_bord.php');
        }
        return $centreId;
    }

    public static function getCsrfToken()
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function validCsrf($token)
    {
        return $token && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    private static function ip()
    {
        // REMOTE_ADDR uniquement : X-Forwarded-For est falsifiable par le client.
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    }

    // ------------------------------------------------------------------
    // Inscription (connexion : AuthConnexionTrait ; profil : AuthProfilTrait ; mot de passe oublié : AuthReinitTrait)
    // ------------------------------------------------------------------

    public function register(array $post)
    {
        if (!self::validCsrf($post['csrf_token'] ?? null)) {
            return ['Jeton de sécurité invalide. Veuillez réessayer.'];
        }

        $username = trim($post['username'] ?? '');
        $email    = trim($post['email'] ?? '');
        $password = $post['password'] ?? '';
        $confirm  = $post['password_confirm'] ?? '';
        $phone    = UserC::normaliserTelephone($post['phone'] ?? '');
        $groupe   = (string) ($post['blood_group'] ?? '');
        $erreurs  = [];

        if ($username === '' || $email === '' || $password === '' || $phone === '' || $groupe === '') {
            $erreurs[] = 'Tous les champs sont obligatoires.';
        }
        $erreurs = array_merge($erreurs, UserC::erreursIdentite($username, $email));
        $erreurs = array_merge($erreurs, UserC::erreursDonneur($phone, $groupe));
        $erreurs = array_merge($erreurs, UserC::erreursMotDePasse($password, $confirm));
        if ($erreurs) {
            return $erreurs;
        }

        $uc = new UserC();
        if ($uc->existe($email, $username)) {
            return ['Cet e-mail ou ce nom est déjà utilisé.'];
        }

        // Le rôle est toujours forcé à « user » : pas d'auto-promotion.
        $user = new User($username, $email, password_hash($password, PASSWORD_DEFAULT), 'user', null);
        $user->setPhone($phone);
        $user->setBloodGroup($groupe);
        if (!$uc->addUser($user)) {
            return ['Erreur lors de la création du compte.'];
        }
        return [];
    }

}
