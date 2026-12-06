<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/PhotoC.php';
require_once __DIR__ . '/traits/UserConnexionTrait.php';
require_once __DIR__ . '/traits/UserProfilTrait.php';
require_once __DIR__ . '/traits/UserReinitTrait.php';
require_once __DIR__ . '/traits/UserPhotoTrait.php';
require_once __DIR__ . '/traits/UserBanTrait.php';
require_once __DIR__ . '/traits/UserSupprimerTrait.php';

class UserC extends Controller
{
    // Fonctionnalités réparties dans Controllers/traits/ (un fichier par fonctionnalité).
    use UserConnexionTrait, UserProfilTrait, UserReinitTrait, UserPhotoTrait, UserBanTrait, UserSupprimerTrait;

    public const MDP_MIN = 8;
    public const MDP_MAX = 72;

    // ------------------------------------------------------------------
    // CRUD
    // ------------------------------------------------------------------

    public function addUser($utilisateur)
    {
        $sql = "INSERT INTO users (username, email, password, role, centre_id, is_active, phone, blood_group)
                VALUES (:username, :email, :password, :role, :centre_id, :is_active, :phone, :blood_group)";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'username' => $utilisateur->getUsername(),
                'email' => $utilisateur->getEmail(),
                'password' => $utilisateur->getPassword(),
                'role' => $utilisateur->getRole(),
                'centre_id' => $utilisateur->getRole() === 'centre' ? $utilisateur->getCentreId() : null,
                'is_active' => (int) $utilisateur->getActive(),
                'phone' => $utilisateur->getPhone() ?: null,
                'blood_group' => $utilisateur->getBloodGroup() ?: null,
            ]);
            return true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /**
     * Liste des comptes, avec filtres optionnels : ['role' => 'admin', 'statut' => '1'|'0'].
     * Les fragments SQL sont fixes ; les valeurs passent par des paramètres liés.
     */
    public function listeUsers(array $filtres = [])
    {
        $where = [];
        $params = [];
        if (!empty($filtres['role']) && array_key_exists($filtres['role'], labels()['role'])) {
            $where[] = 'u.role = :role';
            $params['role'] = $filtres['role'];
        }
        if (isset($filtres['statut']) && in_array($filtres['statut'], ['0', '1'], true)) {
            $where[] = 'u.is_active = :actif';
            $params['actif'] = (int) $filtres['statut'];
        }
        $sql = "SELECT u.*, c.name AS centre
                FROM users u
                LEFT JOIN centres c ON c.id = u.centre_id"
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY u.id';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function getUser($id)
    {
        $sql = "SELECT * FROM users WHERE id = :id";
        $params = ['id' => $id];
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            $ligne = $query->fetch();
            return $ligne ? $ligne : null;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    /**
     * Mise à jour complète par l'administrateur : nom, e-mail, rôle, centre, statut.
     * $nouveauHash (facultatif) remplace le mot de passe ; null = inchangé.
     */
    public function updateUser($utilisateur, $id, $nouveauHash = null)
    {
        $sql = "UPDATE users
                SET username = :username, email = :email, role = :role,
                    centre_id = :centre_id, is_active = :is_active"
            . ($nouveauHash !== null ? ", password = :password" : "")
            . " WHERE id = :id";
        $db = config::getConnexion();
        try {
            $params = [
                'username' => $utilisateur->getUsername(),
                'email' => $utilisateur->getEmail(),
                'role' => $utilisateur->getRole(),
                // un centre n'a de sens que pour le rôle « centre » (pas de centre_id périmé)
                'centre_id' => $utilisateur->getRole() === 'centre' ? $utilisateur->getCentreId() : null,
                'is_active' => (int) $utilisateur->getActive(),
                'id' => $id,
            ];
            if ($nouveauHash !== null) {
                $params['password'] = $nouveauHash;
            }
            $query = $db->prepare($sql);
            $query->execute($params);
            return true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    // ------------------------------------------------------------------
    // Validation (côté serveur ; le JavaScript n'est qu'un confort)
    // ------------------------------------------------------------------

    /** Règles de mot de passe communes à l'inscription, au changement et à la réinitialisation. */
    public static function erreursMotDePasse($motDePasse, $confirmation)
    {
        $erreurs = [];
        if (strlen($motDePasse) < self::MDP_MIN) {
            $erreurs[] = 'Le mot de passe doit contenir au moins ' . self::MDP_MIN . ' caractères.';
        }
        if (strlen($motDePasse) > self::MDP_MAX) {
            $erreurs[] = 'Le mot de passe ne doit pas dépasser ' . self::MDP_MAX . ' caractères.';
        }
        if (!preg_match('/[A-Za-z]/', $motDePasse) || !preg_match('/[0-9]/', $motDePasse)) {
            $erreurs[] = 'Le mot de passe doit contenir au moins une lettre et un chiffre.';
        }
        if ($motDePasse !== $confirmation) {
            $erreurs[] = 'Les mots de passe ne correspondent pas.';
        }
        return $erreurs;
    }

    /** Règles communes au nom d'utilisateur et à l'e-mail. */
    public static function erreursIdentite($username, $email)
    {
        $erreurs = [];
        if (!preg_match('/^[a-zA-Z0-9_\-]{3,50}$/', $username)) {
            $erreurs[] = 'Le nom doit contenir 3 à 50 caractères (lettres, chiffres, _ ou -).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $erreurs[] = 'Adresse e-mail invalide.';
        }
        return $erreurs;
    }

    /** Retire espaces, points et tirets : « +216 22 333 444 » devient « +21622333444 ». */
    public static function normaliserTelephone($telephone)
    {
        return preg_replace('/[\s.\-]+/', '', trim((string) $telephone));
    }

    /**
     * Téléphone (numéro tunisien à 8 chiffres, +216 facultatif) et groupe sanguin
     * (un des 8 groupes ou « unknown » = Je ne sais pas).
     * $obligatoire = false : les champs vides sont acceptés (comptes admin / centre).
     */
    public static function erreursDonneur($telephone, $groupe, $obligatoire = true)
    {
        $erreurs = [];
        if (($obligatoire || $telephone !== '') && !preg_match('/^(\+216)?[234579][0-9]{7}$/', $telephone)) {
            $erreurs[] = 'Numéro de téléphone invalide : 8 chiffres, avec ou sans +216.';
        }
        if (($obligatoire || $groupe !== '') && !array_key_exists($groupe, labels()['blood_user'])) {
            $erreurs[] = 'Veuillez choisir votre groupe sanguin (ou « Je ne sais pas »).';
        }
        return $erreurs;
    }

    /** Met le centre à null si le rôle n'est pas « centre » (évite un centre_id périmé). */
    public function normaliser($utilisateur)
    {
        if ($utilisateur->getRole() !== 'centre') {
            $utilisateur->setCentreId(null);
        }
        return $utilisateur;
    }

    /**
     * Validation d'un compte saisi par l'administrateur.
     * $motDePasse = null : mot de passe non vérifié (modification sans changement de mot de passe).
     * $idCourant : id du compte modifié (0 pour une création), utilisé pour l'unicité.
     */
    public function valider($utilisateur, $motDePasse = null, $confirmation = '', $idCourant = 0)
    {
        $c = $this->normaliser($utilisateur);
        $erreurs = self::erreursIdentite($c->getUsername(), $c->getEmail());

        if (!array_key_exists($c->getRole(), labels()['role'])) {
            $erreurs[] = 'Rôle : valeur invalide.';
        }
        if (!in_array((int) $c->getActive(), [0, 1], true)) {
            $erreurs[] = 'Statut : valeur invalide.';
        }
        if ($c->getCentreId() !== null && $c->getCentreId() <= 0) {
            $erreurs[] = 'Centre rattaché : valeur invalide.';
        } elseif ($c->getCentreId() !== null && !$this->centreExiste($c->getCentreId())) {
            $erreurs[] = 'Centre rattaché : ce centre n\'existe pas.';
        }
        if ($c->getRole() === 'centre' && !$c->getCentreId()) {
            $erreurs[] = 'Un compte « centre » doit être rattaché à un centre.';
        }
        if ($motDePasse !== null) {
            $erreurs = array_merge($erreurs, self::erreursMotDePasse($motDePasse, $confirmation));
        }
        if (!$erreurs && $this->existeAutre($c->getEmail(), $c->getUsername(), (int) $idCourant)) {
            $erreurs[] = 'Cet e-mail ou ce nom d\'utilisateur est déjà utilisé.';
        }
        return $erreurs;
    }

    // ------------------------------------------------------------------
    // Requêtes de lecture
    // ------------------------------------------------------------------

    public function existe($email, $username)
    {
        return $this->existeAutre($email, $username, 0);
    }

    /** Vrai si un autre compte (id différent) utilise déjà cet e-mail ou ce nom. */
    public function existeAutre($email, $username, $idExclu)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT COUNT(*) FROM users WHERE (email = :email OR username = :username) AND id <> :id');
            $query->execute(['email' => $email, 'username' => $username, 'id' => $idExclu]);
            return (int) $query->fetchColumn() > 0;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return true;
        }
    }

    public function centreExiste($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT COUNT(*) FROM centres WHERE id = :id');
            $query->execute(['id' => $id]);
            return (int) $query->fetchColumn() > 0;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function getCentreId($userId)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT centre_id FROM users WHERE id = :id');
            $query->execute(['id' => $userId]);
            $id = $query->fetchColumn();
            return $id ? (int) $id : null;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    public function countByRole($role)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT COUNT(*) FROM users WHERE role = :role');
            $query->execute(['role' => $role]);
            return (int) $query->fetchColumn();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 0;
        }
    }


}
