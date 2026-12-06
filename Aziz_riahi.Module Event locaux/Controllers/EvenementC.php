<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Evenement.php';

class EvenementC
{
    public function addEvenement($evenement)
    {
        $sql = "INSERT INTO evenements (title, type, start_date, end_date, representative, local_id)
                VALUES (:title, :type, :start_date, :end_date, :representative, :local_id)";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($this->parametres($evenement));
            return true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /** Back Office : tous les événements avec leur local (jointure INNER JOIN). */
    public function listeEvenements()
    {
        $sql = "SELECT e.*, l.name AS local_name, l.address AS local_address, l.status AS local_status, l.photo AS local_photo
                FROM evenements e
                INNER JOIN locals l ON l.id = e.local_id
                ORDER BY e.start_date DESC";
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

    public function getEvenement($id)
    {
        $sql = "SELECT * FROM evenements WHERE id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            $ligne = $query->fetch();
            return $ligne ? $ligne : null;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    public function updateEvenement($evenement, $id)
    {
        $sql = "UPDATE evenements SET title = :title, type = :type, start_date = :start_date,
                end_date = :end_date, representative = :representative, local_id = :local_id
                WHERE id = :id";
        $db = config::getConnexion();
        try {
            $params = $this->parametres($evenement);
            $params['id'] = $id;
            $query = $db->prepare($sql);
            $query->execute($params);
            return true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function deleteEvenement($id)
    {
        $sql = "DELETE FROM evenements WHERE id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            return $query->rowCount() > 0;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function valider($evenement)
    {
        $e = $evenement;
        $erreurs = [];

        if ($e->getTitle() === '') {
            $erreurs[] = "Titre est obligatoire.";
        } elseif (mb_strlen($e->getTitle()) < 3 || mb_strlen($e->getTitle()) > 150) {
            $erreurs[] = "Titre : entre 3 et 150 caractères.";
        }

        if (!array_key_exists($e->getType(), labels()['evenement_type'])) {
            $erreurs[] = "Type d'événement invalide.";
        }

        if ($e->getRepresentative() === '') {
            $erreurs[] = "Représentant est obligatoire.";
        } elseif (mb_strlen($e->getRepresentative()) < 3 || mb_strlen($e->getRepresentative()) > 120) {
            $erreurs[] = "Représentant : entre 3 et 120 caractères.";
        }

        $debut = strtotime($e->getStartDate());
        $fin = strtotime($e->getEndDate());
        if ($e->getStartDate() === '' || $e->getEndDate() === '') {
            $erreurs[] = "Les dates de début et de fin sont obligatoires.";
        } elseif ($debut === false || $fin === false) {
            $erreurs[] = "Les dates de début et de fin doivent être valides.";
        } elseif ($fin <= $debut) {
            $erreurs[] = "La date de fin doit être postérieure à la date de début.";
        }

        if (!ctype_digit((string) $e->getLocalId()) || (int) $e->getLocalId() < 1) {
            $erreurs[] = "Local est obligatoire.";
        } else {
            $q = config::getConnexion()->prepare('SELECT id FROM locals WHERE id = :id');
            $q->execute(['id' => (int) $e->getLocalId()]);
            if (!$q->fetchColumn()) {
                $erreurs[] = "Ce local n'existe pas.";
            }
        }
        return $erreurs;
    }

    /**
     * Front Office : événements en cours ou à venir, avec leur local (données publiques uniquement).
     * Avec PDO sans émulation, chaque paramètre nommé ne peut apparaître qu'une fois : d'où :q1, :q2, :q3.
     */
    public function evenementsAVenir($recherche = '', $type = null)
    {
        $sql = "SELECT e.id, e.title, e.type, e.start_date, e.end_date, e.representative,
                       l.name AS local_name, l.address AS local_address, l.capacity AS local_capacity,
                       l.status AS local_status, l.photo AS local_photo
                FROM evenements e
                INNER JOIN locals l ON l.id = e.local_id
                WHERE e.end_date >= NOW()
                  AND (e.title LIKE :q1 OR e.representative LIKE :q2 OR l.name LIKE :q3)";
        $params = ['q1' => '%' . $recherche . '%', 'q2' => '%' . $recherche . '%', 'q3' => '%' . $recherche . '%'];
        if ($type !== null) {
            $sql .= " AND e.type = :type";
            $params['type'] = $type;
        }
        $sql .= " ORDER BY e.start_date ASC";
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    }

    /** Dates du formulaire (datetime-local) converties au format DATETIME de MySQL. */
    private function parametres($evenement)
    {
        return [
            'title' => $evenement->getTitle(),
            'type' => $evenement->getType(),
            'start_date' => date('Y-m-d H:i:s', strtotime($evenement->getStartDate())),
            'end_date' => date('Y-m-d H:i:s', strtotime($evenement->getEndDate())),
            'representative' => $evenement->getRepresentative(),
            'local_id' => (int) $evenement->getLocalId(),
        ];
    }
}
