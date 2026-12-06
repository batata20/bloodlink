<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Reclamation.php';

class ReclamationC
{
    public function addReclamation(Reclamation $reclamation)
    {
        $sql = "INSERT INTO reclamations (user_id, subject, description, status)
                VALUES (:user_id, :subject, :description, 'open')";
        try {
            $query = config::getConnexion()->prepare($sql);
            return $query->execute([
                'user_id' => $reclamation->getUserId(),
                'subject' => $reclamation->getSubject(),
                'description' => $reclamation->getDescription(),
            ]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function listeReclamations()
    {
        $sql = "SELECT r.*, u.username AS author,
                    (SELECT COUNT(*) FROM reponses p WHERE p.reclamation_id = r.id) AS nombre_reponses
                FROM reclamations r
                INNER JOIN users u ON u.id = r.user_id
                ORDER BY r.created_at DESC, r.id DESC";
        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute();
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function reclamationsUtilisateur($userId)
    {
        $sql = "SELECT r.*,
                    (SELECT COUNT(*) FROM reponses p WHERE p.reclamation_id = r.id) AS nombre_reponses
                FROM reclamations r
                WHERE r.user_id = :user_id
                ORDER BY r.created_at DESC, r.id DESC";
        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute(['user_id' => (int) $userId]);
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function getReclamation($id)
    {
        try {
            $query = config::getConnexion()->prepare('SELECT * FROM reclamations WHERE id = :id');
            $query->execute(['id' => (int) $id]);
            $ligne = $query->fetch();
            return $ligne ? $ligne : null;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    public function reclamationAvecReponses($id, $userId = null)
    {
        $sql = "SELECT r.*, u.username AS author, u.email AS author_email,
                    (SELECT COUNT(*) FROM reponses total WHERE total.reclamation_id = r.id) AS nombre_reponses,
                    p.id AS response_id, p.content AS response_content,
                    p.created_at AS response_created_at, admin.username AS admin_name
                FROM reclamations r
                INNER JOIN users u ON u.id = r.user_id
                LEFT JOIN reponses p ON p.reclamation_id = r.id
                LEFT JOIN users admin ON admin.id = p.admin_id
                WHERE r.id = :id";
        $params = ['id' => (int) $id];
        if ($userId !== null) {
            $sql .= ' AND r.user_id = :user_id';
            $params['user_id'] = (int) $userId;
        }
        $sql .= ' ORDER BY p.created_at ASC, p.id ASC';
        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute($params);
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function getReclamationPourUtilisateur($id, $userId)
    {
        try {
            $query = config::getConnexion()->prepare(
                'SELECT * FROM reclamations WHERE id = :id AND user_id = :user_id'
            );
            $query->execute(['id' => (int) $id, 'user_id' => (int) $userId]);
            $ligne = $query->fetch();
            return $ligne ? $ligne : null;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    public function updateReclamationUtilisateur(Reclamation $reclamation, $id, $userId)
    {
        $sql = "UPDATE reclamations
                SET subject = :subject, description = :description
                WHERE id = :id AND user_id = :user_id AND status = 'open'
                  AND NOT EXISTS (
                    SELECT 1 FROM reponses p WHERE p.reclamation_id = reclamations.id
                  )";
        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute([
                'subject' => $reclamation->getSubject(),
                'description' => $reclamation->getDescription(),
                'id' => (int) $id,
                'user_id' => (int) $userId,
            ]);
            if ($query->rowCount() > 0) {
                return true;
            }
            $verification = config::getConnexion()->prepare(
                "SELECT 1 FROM reclamations r
                 WHERE r.id = :id AND r.user_id = :user_id AND r.status = 'open'
                   AND NOT EXISTS (SELECT 1 FROM reponses p WHERE p.reclamation_id = r.id)"
            );
            $verification->execute(['id' => (int) $id, 'user_id' => (int) $userId]);
            return (bool) $verification->fetchColumn();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function updateStatus($id, $status)
    {
        if (!in_array($status, ['open', 'answered', 'closed'], true)) {
            return false;
        }
        try {
            $query = config::getConnexion()->prepare('UPDATE reclamations SET status = :status WHERE id = :id');
            $query->execute(['status' => $status, 'id' => (int) $id]);
            if ($query->rowCount() > 0) {
                return true;
            }
            $verification = config::getConnexion()->prepare('SELECT 1 FROM reclamations WHERE id = :id');
            $verification->execute(['id' => (int) $id]);
            return (bool) $verification->fetchColumn();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function deleteReclamation($id)
    {
        try {
            $query = config::getConnexion()->prepare('DELETE FROM reclamations WHERE id = :id');
            $query->execute(['id' => (int) $id]);
            return $query->rowCount() > 0;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function valider(Reclamation $reclamation)
    {
        $erreurs = [];
        $sujet = trim($reclamation->getSubject());
        $description = trim($reclamation->getDescription());

        if (mb_strlen($sujet) < 5 || mb_strlen($sujet) > 100) {
            $erreurs[] = 'Le sujet doit contenir entre 5 et 100 caractères.';
        }
        if (mb_strlen($description) < 10 || mb_strlen($description) > 2000) {
            $erreurs[] = 'La description doit contenir entre 10 et 2000 caractères.';
        }
        if (!$reclamation->getUserId() || (int) $reclamation->getUserId() <= 0) {
            $erreurs[] = 'Utilisateur invalide.';
        }
        return $erreurs;
    }
}
