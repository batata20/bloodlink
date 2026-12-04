<?php

/**
 * UserC : suppression d'un compte. Tâche : delete user.
 */
trait UserSupprimerTrait
{
    /**
     * Supprime un compte, quel que soit son rôle. L'interdiction de se supprimer soi-même
     * est vérifiée par supprimer_utilisateur.php.
     * Les relations ON DELETE CASCADE / SET NULL sont appliquées par MySQL.
     */
    public function deleteUser($id)
    {
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            return false;
        }
        $compte = $this->getUser($id);
        $sql = "DELETE FROM users WHERE id = :id";
        $params = ['id' => $id];
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            if ($query->rowCount() !== 1) {
                return false;
            }
            PhotoC::effacer($compte['photo'] ?? null);
            return true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }
}
