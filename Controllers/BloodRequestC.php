<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/BloodRequest.php';

/**
 * CRUD des demandes de sang (table blood_requests).
 * $userId = null : accès complet (Back Office) ; sinon, la requête est limitée aux lignes de cet utilisateur.
 */
class BloodRequestC
{
    public function addRequest($demande)
    {
        $sql = "INSERT INTO blood_requests (user_id, subject, blood_group, quantity, status, situation)
                VALUES (:user_id, :subject, :blood_group, :quantity, :status, :situation)";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'user_id' => $demande->getUserId(),
                'subject' => $demande->getSubject(),
                'blood_group' => $demande->getBloodGroup(),
                'quantity' => (int) $demande->getQuantity(),
                'status' => $demande->getStatus(),
                'situation' => $demande->getSituation(),
            ]);
            return true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /** Liste complète pour le Back Office (avec le nom du demandeur). */
    public function listeRequests()
    {
        $sql = "SELECT r.*, u.username AS demandeur
                FROM blood_requests r
                INNER JOIN users u ON u.id = r.user_id
                ORDER BY r.id DESC";
        $db = config::getConnexion();
        try {
            return $db->query($sql)->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function getRequest($id, $userId = null)
    {
        $sql = "SELECT * FROM blood_requests WHERE id = :id" . ($userId !== null ? " AND user_id = :uid" : '');
        $params = ['id' => $id] + ($userId !== null ? ['uid' => $userId] : []);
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

    public function updateRequest($demande, $id, $userId = null)
    {
        $sql = "UPDATE blood_requests
                SET subject = :subject, blood_group = :blood_group, quantity = :quantity, status = :status, situation = :situation
                WHERE id = :id" . ($userId !== null ? " AND user_id = :uid" : '');
        $params = [
            'subject' => $demande->getSubject(),
            'blood_group' => $demande->getBloodGroup(),
            'quantity' => (int) $demande->getQuantity(),
            'status' => $demande->getStatus(),
            'situation' => $demande->getSituation(),
            'id' => $id,
        ];
        if ($userId !== null) {
            $params['uid'] = $userId;
        }
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            return true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function deleteRequest($id, $userId = null)
    {
        $sql = "DELETE FROM blood_requests WHERE id = :id" . ($userId !== null ? " AND user_id = :uid" : '');
        $params = ['id' => $id] + ($userId !== null ? ['uid' => $userId] : []);
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            return $query->rowCount() > 0;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /** Validation côté serveur (miroir de la validation JavaScript). */
    public function valider($demande)
    {
        $erreurs = [];
        $sujet = $demande->getSubject();

        if ($sujet === '' || mb_strlen($sujet) < 3 || mb_strlen($sujet) > 150) {
            $erreurs[] = "Sujet : entre 3 et 150 caractères.";
        }
        if (!array_key_exists($demande->getBloodGroup(), labels()['blood'])) {
            $erreurs[] = "Groupe sanguin : valeur invalide.";
        }
        $q = (string) $demande->getQuantity();
        if (!ctype_digit($q) || (int) $q < 1 || (int) $q > 20) {
            $erreurs[] = "Quantité : nombre entier de poches entre 1 et 20.";
        }
        if (!array_key_exists($demande->getStatus(), labels()['request'])) {
            $erreurs[] = "Statut : valeur invalide.";
        }
        $situation = $demande->getSituation();
        if (mb_strlen($situation) < 10 || mb_strlen($situation) > 1000) {
            $erreurs[] = "Situation : entre 10 et 1000 caractères.";
        }
        return $erreurs;
    }

    /** Liste publique (Front Office), filtrable par groupe, statut et demandeur. */
    public function demandesFiltrees($groupe = null, $statut = null, $userId = null, $limite = 100)
    {
        $sql = "SELECT r.*, u.username AS demandeur
                FROM blood_requests r
                INNER JOIN users u ON u.id = r.user_id
                WHERE 1 = 1";
        $params = [];
        if ($groupe) {
            $sql .= ' AND r.blood_group = :b';
            $params['b'] = $groupe;
        }
        if ($statut) {
            $sql .= ' AND r.status = :s';
            $params['s'] = $statut;
        }
        if ($userId !== null) {
            $sql .= ' AND r.user_id = :uid';
            $params['uid'] = $userId;
        }
        $sql .= " ORDER BY r.id DESC LIMIT " . (int) $limite;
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
}
