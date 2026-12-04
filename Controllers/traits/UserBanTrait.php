<?php

/**
 * UserC : bannir / débannir un compte et garde-fous sur les administrateurs. Tâche : ban user.
 */
trait UserBanTrait
{
    public function setActive($id, $actif)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('UPDATE users SET is_active = :actif WHERE id = :id');
            $query->execute(['actif' => (int) $actif, 'id' => $id]);
            return true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /**
     * Garde-fous sur les comptes administrateurs. Renvoie un message d'erreur ou null.
     * - on ne peut pas se rétrograder ni se désactiver soi-même (auto-verrouillage) ;
     * - il doit toujours rester au moins un administrateur actif.
     */
    public function erreurGarde($idCible, $nouveauRole, $nouvelActif, $idSession)
    {
        $cible = $this->getUser($idCible);
        if (!$cible) {
            return null;
        }
        $estAdminActif = $cible['role'] === 'admin' && (int) $cible['is_active'] === 1;
        $resteAdminActif = $nouveauRole === 'admin' && (int) $nouvelActif === 1;
        if (!$estAdminActif || $resteAdminActif) {
            return null;
        }
        if ((int) $idCible === (int) $idSession) {
            return 'Vous ne pouvez pas retirer votre propre rôle d\'administrateur ni désactiver votre propre compte.';
        }
        if ($this->countAdminsActifs() <= 1) {
            return 'Il doit rester au moins un administrateur actif.';
        }
        return null;
    }

    public function countAdminsActifs()
    {
        $db = config::getConnexion();
        try {
            return (int) $db->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1")->fetchColumn();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 0;
        }
    }
}
