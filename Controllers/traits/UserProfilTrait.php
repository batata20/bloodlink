<?php

/**
 * UserC : mise à jour du profil et du mot de passe. Tâche : update user.
 */
trait UserProfilTrait
{
    /** Profil modifié par le titulaire du compte : nom, e-mail, téléphone et groupe sanguin. */
    public function updateProfil($id, $username, $email, $phone, $bloodGroup)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('UPDATE users SET username = :username, email = :email,
                                   phone = :phone, blood_group = :blood_group WHERE id = :id');
            $query->execute(['username' => $username, 'email' => $email, 'phone' => $phone ?: null,
                             'blood_group' => $bloodGroup ?: null, 'id' => $id]);
            return true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function updatePassword($id, $hash)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('UPDATE users SET password = :password WHERE id = :id');
            $query->execute(['password' => $hash, 'id' => $id]);
            return true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }
}
