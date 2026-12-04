<?php

/**
 * UserC : lecture par e-mail et protection contre la force brute (table login_attempts). Tâche : sign in.
 */
trait UserConnexionTrait
{
    public function findByEmail($email)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
            $query->execute(['email' => $email]);
            $ligne = $query->fetch();
            return $ligne ? $ligne : null;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    public function enregistrerEchec($cle, $ip)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('INSERT INTO login_attempts (email, ip, attempted_at) VALUES (:cle, :ip, :maintenant)');
            $query->execute(['cle' => substr(strtolower($cle), 0, 190), 'ip' => substr($ip, 0, 45), 'maintenant' => date('Y-m-d H:i:s')]);
            // ménage : on ne garde pas plus d'un jour d'historique
            $db->prepare('DELETE FROM login_attempts WHERE attempted_at < :limite')
                ->execute(['limite' => date('Y-m-d H:i:s', time() - 86400)]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
        }
    }

    public function nbEchecsRecents($cle, $ip, $minutes)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT COUNT(*) FROM login_attempts WHERE email = :cle AND ip = :ip AND attempted_at >= :limite');
            $query->execute([
                'cle' => substr(strtolower($cle), 0, 190),
                'ip' => substr($ip, 0, 45),
                'limite' => date('Y-m-d H:i:s', time() - $minutes * 60),
            ]);
            return (int) $query->fetchColumn();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 0;
        }
    }

    public function effacerEchecs($cle, $ip)
    {
        $db = config::getConnexion();
        try {
            $db->prepare('DELETE FROM login_attempts WHERE email = :cle AND ip = :ip')
                ->execute(['cle' => substr(strtolower($cle), 0, 190), 'ip' => substr($ip, 0, 45)]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
        }
    }
}
