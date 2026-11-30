<?php

/**
 * UserC : jetons de réinitialisation du mot de passe (table password_resets). Tâche : reset password.
 */
trait UserReinitTrait
{
    /** Crée un jeton valable 1 h (un seul jeton actif par compte) ; renvoie le jeton en clair. */
    public function creerJetonReinit($userId)
    {
        $jeton = bin2hex(random_bytes(32));
        $db = config::getConnexion();
        try {
            $db->prepare('DELETE FROM password_resets WHERE user_id = :id OR expires_at < :maintenant')
                ->execute(['id' => $userId, 'maintenant' => date('Y-m-d H:i:s')]);
            $db->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (:id, :hash, :exp)')
                ->execute([
                    'id' => $userId,
                    'hash' => hash('sha256', $jeton),
                    'exp' => date('Y-m-d H:i:s', time() + 3600),
                ]);
            return $jeton;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    /** Renvoie la ligne du jeton s'il existe, n'est pas expiré et si le compte est actif. */
    public function trouverJetonValide($jeton)
    {
        if (!preg_match('/^[a-f0-9]{64}$/', (string) $jeton)) {
            return null;
        }
        $db = config::getConnexion();
        try {
            $query = $db->prepare(
                'SELECT r.id, r.user_id FROM password_resets r
                 INNER JOIN users u ON u.id = r.user_id AND u.is_active = 1
                 WHERE r.token_hash = :hash AND r.expires_at > :maintenant LIMIT 1'
            );
            $query->execute(['hash' => hash('sha256', $jeton), 'maintenant' => date('Y-m-d H:i:s')]);
            $ligne = $query->fetch();
            return $ligne ? $ligne : null;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    public function supprimerJetons($userId)
    {
        $db = config::getConnexion();
        try {
            $db->prepare('DELETE FROM password_resets WHERE user_id = :id')->execute(['id' => $userId]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
        }
    }
}
