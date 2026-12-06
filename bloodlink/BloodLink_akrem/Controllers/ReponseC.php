<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Reponse.php';

class ReponseC
{
    public function ajouterReponse(Reponse $reponse)
    {
        $db = config::getConnexion();
        try {
            $db->beginTransaction();

            $admin = $db->prepare("SELECT role FROM users WHERE id = :id FOR UPDATE");
            $admin->execute(['id' => (int) $reponse->getAdminId()]);
            if ($admin->fetchColumn() !== 'admin') {
                $db->rollBack();
                return false;
            }

            $reclamation = $db->prepare('SELECT status FROM reclamations WHERE id = :id FOR UPDATE');
            $reclamation->execute(['id' => (int) $reponse->getReclamationId()]);
            $status = $reclamation->fetchColumn();
            if ($status === false || $status === 'closed') {
                $db->rollBack();
                return false;
            }

            $insert = $db->prepare(
                'INSERT INTO reponses (reclamation_id, admin_id, content)
                 VALUES (:reclamation_id, :admin_id, :content)'
            );
            $insert->execute([
                'reclamation_id' => (int) $reponse->getReclamationId(),
                'admin_id' => (int) $reponse->getAdminId(),
                'content' => $reponse->getContent(),
            ]);
            $update = $db->prepare("UPDATE reclamations SET status = 'answered' WHERE id = :id");
            $update->execute(['id' => (int) $reponse->getReclamationId()]);
            $db->commit();
            return true;
        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log($e->getMessage());
            return false;
        }
    }

    public function listeReponses($reclamationId)
    {
        $sql = "SELECT p.*, u.username AS admin_name
                FROM reponses p
                INNER JOIN users u ON u.id = p.admin_id
                WHERE p.reclamation_id = :reclamation_id
                ORDER BY p.created_at ASC, p.id ASC";
        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute(['reclamation_id' => (int) $reclamationId]);
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function getReponse($id)
    {
        try {
            $query = config::getConnexion()->prepare('SELECT * FROM reponses WHERE id = :id');
            $query->execute(['id' => (int) $id]);
            $ligne = $query->fetch();
            return $ligne ? $ligne : null;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    public function updateReponse(Reponse $reponse, $id)
    {
        try {
            $query = config::getConnexion()->prepare(
                'UPDATE reponses SET content = :content WHERE id = :id'
            );
            $query->execute(['content' => $reponse->getContent(), 'id' => (int) $id]);
            if ($query->rowCount() > 0) {
                return true;
            }
            $verification = config::getConnexion()->prepare('SELECT 1 FROM reponses WHERE id = :id');
            $verification->execute(['id' => (int) $id]);
            return (bool) $verification->fetchColumn();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function deleteReponse($id)
    {
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            $selection = $db->prepare('SELECT reclamation_id FROM reponses WHERE id = :id FOR UPDATE');
            $selection->execute(['id' => (int) $id]);
            $reclamationId = $selection->fetchColumn();
            if ($reclamationId === false) {
                $db->rollBack();
                return false;
            }

            $suppression = $db->prepare('DELETE FROM reponses WHERE id = :id');
            $suppression->execute(['id' => (int) $id]);
            $statut = $db->prepare("SELECT status FROM reclamations WHERE id = :id FOR UPDATE");
            $statut->execute(['id' => (int) $reclamationId]);
            if ($statut->fetchColumn() === 'answered') {
                $compte = $db->prepare('SELECT COUNT(*) FROM reponses WHERE reclamation_id = :id');
                $compte->execute(['id' => (int) $reclamationId]);
                if ((int) $compte->fetchColumn() === 0) {
                    $reouvrir = $db->prepare("UPDATE reclamations SET status = 'open' WHERE id = :id");
                    $reouvrir->execute(['id' => (int) $reclamationId]);
                }
            }
            $db->commit();
            return true;
        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log($e->getMessage());
            return false;
        }
    }

    public function valider(Reponse $reponse)
    {
        $longueur = mb_strlen(trim($reponse->getContent()));
        if ($longueur < 1 || $longueur > 2000) {
            return ['La réponse doit contenir entre 1 et 2000 caractères.'];
        }
        return [];
    }
}
