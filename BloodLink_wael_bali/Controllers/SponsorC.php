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
        $sql = "DELETE FROM sponsors WHERE id = :id";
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

        if ($c->getName() === '') {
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
        return $erreurs;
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
