<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Donation.php';

/**
 * CRUD des dons de sang (table donations).
 * $userId = null : accès complet (Back Office) ; sinon, limité aux lignes de cet utilisateur.
 */
class DonationC
{
    public function addDonation($don)
    {
        $sql = "INSERT INTO donations (user_id, kind, blood_group, quantity, amount, description, visibility, request_id)
                VALUES (:user_id, :kind, :blood_group, :quantity, :amount, :description, :visibility, :request_id)";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['user_id' => $don->getUserId()] + $this->champsSelonType($don));
            return true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /** Liste complète pour l'administrateur (identité toujours visible : modération). */
    public function listeDonations()
    {
        $sql = "SELECT d.*, u.username AS donneur, u.phone AS telephone, r.subject AS demande_sujet
                FROM donations d
                INNER JOIN users u ON u.id = d.user_id
                LEFT JOIN blood_requests r ON r.id = d.request_id
                ORDER BY d.id DESC";
        $db = config::getConnexion();
        try {
            return $db->query($sql)->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function getDonation($id, $userId = null)
    {
        $sql = "SELECT * FROM donations WHERE id = :id" . ($userId !== null ? " AND user_id = :uid" : '');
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

    public function updateDonation($don, $id, $userId = null)
    {
        $sql = "UPDATE donations
                SET kind = :kind, blood_group = :blood_group, quantity = :quantity, amount = :amount,
                    description = :description, visibility = :visibility, request_id = :request_id
                WHERE id = :id" . ($userId !== null ? " AND user_id = :uid" : '');
        $params = $this->champsSelonType($don) + ['id' => $id];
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

    public function deleteDonation($id, $userId = null)
    {
        $sql = "DELETE FROM donations WHERE id = :id" . ($userId !== null ? " AND user_id = :uid" : '');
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

    /**
     * Valeurs à enregistrer selon le type : un don de sang n'a pas de montant,
     * un don d'argent n'a ni groupe sanguin ni nombre de poches (NULL en base).
     */
    private function champsSelonType($don)
    {
        $argent = $don->getKind() === 'money';
        return [
            'kind' => $don->getKind(),
            'blood_group' => $argent ? null : $don->getBloodGroup(),
            'quantity' => $argent ? null : (int) $don->getQuantity(),
            'amount' => $argent ? number_format((float) $don->getAmount(), 2, '.', '') : null,
            'description' => $don->getDescription(),
            'visibility' => $don->getVisibility(),
            'request_id' => $don->getRequestId() ?: null,
        ];
    }

    /** Vérifie que la demande référencée existe (côté 1 de la relation 1-N). */
    private function demandeExiste($idDemande)
    {
        try {
            $query = config::getConnexion()->prepare("SELECT 1 FROM blood_requests WHERE id = :id");
            $query->execute(['id' => $idDemande]);
            return (bool) $query->fetchColumn();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /** Demandes proposables dans les formulaires (liste déroulante « Demande associée »). */
    public function demandesPourSelect()
    {
        try {
            return config::getConnexion()->query("SELECT id, subject, blood_group FROM blood_requests ORDER BY id DESC")->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function valider($don)
    {
        $erreurs = [];

        if (!array_key_exists($don->getKind(), labels()['donation_kind'])) {
            $erreurs[] = "Type de don : valeur invalide.";
        } elseif ($don->getKind() === 'blood') {
            if (!array_key_exists($don->getBloodGroup(), labels()['blood'])) {
                $erreurs[] = "Groupe sanguin : valeur invalide.";
            }
            $q = (string) $don->getQuantity();
            if (!ctype_digit($q) || (int) $q < 1 || (int) $q > 10) {
                $erreurs[] = "Quantité : nombre entier de poches entre 1 et 10.";
            }
        } else {
            $m = (string) $don->getAmount();
            if (!is_numeric($m) || (float) $m <= 0 || (float) $m > 1000000) {
                $erreurs[] = "Montant : nombre supérieur à 0 et inférieur ou égal à 1 000 000 DT.";
            }
        }
        $description = $don->getDescription();
        if (mb_strlen($description) < 5 || mb_strlen($description) > 500) {
            $erreurs[] = "Description : entre 5 et 500 caractères.";
        }
        if (!array_key_exists($don->getVisibility(), labels()['visibility'])) {
            $erreurs[] = "Visibilité : valeur invalide.";
        }
        if ($don->getRequestId() !== null && !$this->demandeExiste($don->getRequestId())) {
            $erreurs[] = "Demande associée : demande introuvable.";
        }
        return $erreurs;
    }

    /**
     * Liste publique (Front Office). La confidentialité est appliquée DANS la requête :
     * pour un don « private », le nom et le téléphone ne sont jamais lus (NULL), la Vue
     * ne peut donc pas les afficher par erreur.
     */
    public function donationsPubliques($groupe = null, $userId = null, $kind = null, $limite = 100)
    {
        $sql = "SELECT d.id, d.user_id, d.kind, d.blood_group, d.quantity, d.amount, d.description, d.visibility, d.request_id, d.created_at,
                       r.subject AS demande_sujet,
                       CASE WHEN d.visibility = 'public' THEN u.username END AS donneur,
                       CASE WHEN d.visibility = 'public' THEN u.phone END AS telephone
                FROM donations d
                INNER JOIN users u ON u.id = d.user_id
                LEFT JOIN blood_requests r ON r.id = d.request_id
                WHERE 1 = 1";
        $params = [];
        if ($groupe) {
            $sql .= ' AND d.blood_group = :b';
            $params['b'] = $groupe;
        }
        if ($kind) {
            $sql .= ' AND d.kind = :k';
            $params['k'] = $kind;
        }
        if ($userId !== null) {
            $sql .= ' AND d.user_id = :uid';
            $params['uid'] = $userId;
        }
        $sql .= " ORDER BY d.id DESC LIMIT " . (int) $limite;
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
