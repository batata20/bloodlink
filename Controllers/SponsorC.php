<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Sponsor.php';

class SponsorC
{
    public function addSponsor($sponsor)
    {
        $sql = "INSERT INTO sponsors (name, email, phone)
                VALUES (:name, :email, :phone)";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'name' => $sponsor->getName(),
                'email' => $sponsor->getEmail(),
                'phone' => $sponsor->getPhone(),
            ]);
            return true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function listeSponsors()
    {
        $sql = "SELECT s.*, ct.reference AS contrat
                FROM sponsors s
                LEFT JOIN contracts ct ON ct.sponsor_id = s.id
                ORDER BY s.name";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute();
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function getSponsor($id)
    {
        $sql = "SELECT * FROM sponsors WHERE id = :id";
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

    public function updateSponsor($sponsor, $id)
    {
        $sql = "UPDATE sponsors SET name = :name, email = :email, phone = :phone WHERE id = :id";
        $db = config::getConnexion();
        try {
            $params = [
                'name' => $sponsor->getName(),
                'email' => $sponsor->getEmail(),
                'phone' => $sponsor->getPhone(),
                'id' => $id,
            ];
            $query = $db->prepare($sql);
            $query->execute($params);
            return true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function deleteSponsor($id)
    {
        $sql = "DELETE FROM sponsors WHERE id = :id AND NOT EXISTS (SELECT 1 FROM contracts WHERE sponsor_id = sponsors.id)";
        $params = ['id' => $id];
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

    public function valider($sponsor)
    {
        $c = $sponsor;
        $erreurs = [];

        if (trim($c->getName()) === '') {
            $erreurs[] = "Nom est obligatoire.";
        } elseif (mb_strlen($c->getName()) > 120) {
            $erreurs[] = "Nom : 120 caractères maximum.";
        }

        if (mb_strlen($c->getEmail()) > 150) {
            $erreurs[] = "E-mail : 150 caractères maximum.";
        } elseif ($c->getEmail() !== '' && !filter_var($c->getEmail(), FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = "E-mail : adresse e-mail invalide.";
        }

        if (mb_strlen($c->getPhone()) > 30) {
            $erreurs[] = "Téléphone : 30 caractères maximum.";
        } elseif ($c->getPhone() !== '' && !preg_match('/^[0-9 +().-]{6,30}$/', $c->getPhone())) {
            $erreurs[] = "Téléphone : numéro de téléphone invalide.";
        }
        if (!$erreurs) {
            $q = config::getConnexion()->prepare('SELECT id FROM sponsors WHERE name = :name AND id <> :id');
            $q->execute(['name' => $c->getName(), 'id' => $c->getId() ?? 0]);
            if ($q->fetchColumn()) {
                $erreurs[] = 'Ce nom de sponsor existe déjà.';
            }
        }
        return $erreurs;
    }

    /** Partenaires actuellement actifs : données publiques uniquement. */
    public function partenairesActifs($recherche = '')
    {
        $sql = "SELECT s.id, s.name, ct.start_date, ct.end_date
                FROM sponsors s INNER JOIN contracts ct ON ct.sponsor_id = s.id
                WHERE ct.status = 'active' AND ct.start_date <= CURDATE()
                  AND ct.end_date >= CURDATE() AND s.name LIKE :recherche
                ORDER BY s.name";
        $query = config::getConnexion()->prepare($sql);
        $query->execute(['recherche' => '%' . $recherche . '%']);
        return $query->fetchAll();
    }

    public function options()
    {
        $sql = "SELECT id, name AS label FROM sponsors ORDER BY label";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute();
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }
}
