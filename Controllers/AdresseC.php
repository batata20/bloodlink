<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/Adresse.php';

/**
 * Contrôleur des adresses : CRUD (Chap. 6), jointures (Chap. 7) et règles métiers.
 * Aucun affichage ici : les méthodes renvoient des données aux vues.
 */
class AdresseC
{
    // ------------------------------------------------------------------
    // CRUD
    // ------------------------------------------------------------------

    /**
     * Une adresse ne peut plus être créée seule : elle est créée dans la même
     * transaction que son centre via CentreC::addCentreAvecAdresse().
     * Cette méthode est conservée pour compatibilité avec les anciens appels.
     */
    public function addAdresse($adresse)
    {
        return false;
    }

    /** Insère l'adresse dans une transaction déjà ouverte par CentreC. */
    public function insererDansTransaction(PDO $db, $adresse)
    {
        $sql = "INSERT INTO adresses (name, code, region, latitude, longitude, ville_id)
                VALUES (:name, :code, :region, :latitude, :longitude, :ville_id)";
        $query = $db->prepare($sql);
        $query->execute($this->parametres($adresse));
        return (int) $db->lastInsertId();
    }

    /** Met à jour les informations de l'adresse déjà liée au centre. */
    public function modifierDansTransaction(PDO $db, $adresse, $id)
    {
        $sql = "UPDATE adresses
                SET name = :name, code = :code, region = :region,
                    latitude = :latitude, longitude = :longitude, ville_id = :ville_id
                WHERE id = :id";
        $query = $db->prepare($sql);
        $query->execute($this->parametres($adresse) + ['id' => (int) $id]);
        if ($query->rowCount() === 0 && !$this->getAdresse($id)) {
            throw new RuntimeException('Adresse liée introuvable.');
        }
        return true;
    }

    /** Tous les adresses avec leur nombre de centres (LEFT JOIN : ceux à 0 centre restent affichés). */
    public function listeAdresses()
    {
        $sql = "SELECT g.*, v.name AS ville, COUNT(c.id) AS nb_centres
                FROM adresses g
                INNER JOIN villes v ON v.id = g.ville_id
                LEFT JOIN centres c ON c.adresse_id = g.id
                GROUP BY g.id, g.name, g.code, g.region, g.latitude, g.longitude, v.name
                ORDER BY g.name";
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

    /** Identifiant du centre propriétaire de cette adresse (relation 1,1). */
    public function getCentreId($idAdresse)
    {
        try {
            $q = config::getConnexion()->prepare('SELECT id FROM centres WHERE adresse_id = :id LIMIT 1');
            $q->execute(['id' => (int) $idAdresse]);
            $id = $q->fetchColumn();
            return $id ? (int) $id : null;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    public function getAdresse($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare("SELECT * FROM adresses WHERE id = :id");
            $query->bindValue(':id', (int) $id, PDO::PARAM_INT);
            $query->execute();
            $ligne = $query->fetch();
            return $ligne ? $ligne : null;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    public function updateAdresse($adresse, $id)
    {
        $sql = "UPDATE adresses
                SET name = :name, code = :code, region = :region, latitude = :latitude, longitude = :longitude, ville_id = :ville_id
                WHERE id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($this->parametres($adresse) + ['id' => $id]);
            return true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /** Règle métier : une adresse qui contient des centres ne peut pas être supprimé. */
    public function deleteAdresse($id)
    {
        if ($this->nbCentres($id) !== 0) {
            return false;
        }
        $db = config::getConnexion();
        try {
            $query = $db->prepare("DELETE FROM adresses WHERE id = :id");
            $query->execute(['id' => $id]);
            return $query->rowCount() > 0;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    private function parametres($adresse)
    {
        return [
            'name' => $adresse->getName(),
            'code' => $adresse->getCode(),
            'region' => $adresse->getRegion(),
            'latitude' => $adresse->getLatitude() === '' ? null : $adresse->getLatitude(),
            'longitude' => $adresse->getLongitude() === '' ? null : $adresse->getLongitude(),
            'ville_id' => (int) $adresse->getVilleId(),
        ];
    }

    public function options($idCentre = null, $disponiblesSeulement = true)
    {
        $db = config::getConnexion();
        try {
            $sql = "SELECT a.id, CONCAT(a.name, ' — ', v.name, ' (', a.code, ')') AS label
                    FROM adresses a INNER JOIN villes v ON v.id = a.ville_id";
            if ($disponiblesSeulement) {
                $sql .= " WHERE NOT EXISTS (SELECT 1 FROM centres c WHERE c.adresse_id = a.id AND (:centre_id_null IS NULL OR c.id <> :centre_id_compare))";
            }
            $sql .= " ORDER BY label";
            $query = $db->prepare($sql);
            $query->execute($disponiblesSeulement ? ['centre_id_null' => $idCentre, 'centre_id_compare' => $idCentre] : []);
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function optionsVilles()
    {
        try {
            $query = config::getConnexion()->query("SELECT id, name FROM villes ORDER BY name");
            return $query->fetchAll();
        } catch (PDOException $e) { error_log($e->getMessage()); return []; }
    }

    // ------------------------------------------------------------------
    // Jointure (atelier du Chapitre 7 : « Genre / Album » devient « Adresse / Centre »)
    // ------------------------------------------------------------------

    /** Les centres d'une adresse donné (INNER JOIN sur la clé étrangère). */
    public function afficherCentres($idAdresse)
    {
        $sql = "SELECT c.*, g.name AS adresse
                FROM centres c
                INNER JOIN adresses g ON g.id = c.adresse_id
                WHERE g.id = :id
                ORDER BY c.name";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $idAdresse]);
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    /** Nombre de centres rattachés ; -1 si la requête échoue (on bloque alors la suppression). */
    public function nbCentres($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare("SELECT COUNT(*) FROM centres WHERE adresse_id = :id");
            $query->execute(['id' => $id]);
            return (int) $query->fetchColumn();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return -1;
        }
    }

    // ------------------------------------------------------------------
    // Métier avancé : couverture et indice de tension par adresse
    // ------------------------------------------------------------------

    /**
     * Une ligne par adresse : centres validés, capacité par jour, poches demandées, besoins urgents.
     * La sous-requête « b » donne UNE ligne par centre : sans elle, un centre ayant 3 besoins
     * serait compté 3 fois et sa capacité serait multipliée par 3.
     */
    public function tableauCouverture()
    {
        $sql = "SELECT g.id, g.name, g.code, g.region,
                       COUNT(c.id) AS nb_valides,
                       COALESCE(SUM(c.capacity), 0) AS capacite,
                       COALESCE(SUM(b.poches), 0) AS poches,
                       COALESCE(SUM(b.urgents), 0) AS urgents
                FROM adresses g
                LEFT JOIN centres c ON c.adresse_id = g.id AND c.status = 'validated'
                LEFT JOIN (
                    SELECT centre_id,
                           SUM(quantity) AS poches,
                           SUM(CASE WHEN urgency = 'urgent' AND quantity > 0 THEN 1 ELSE 0 END) AS urgents
                    FROM needs
                    GROUP BY centre_id
                ) b ON b.centre_id = c.id
                GROUP BY g.id, g.name, g.code, g.region
                ORDER BY g.name";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute();
            $lignes = $query->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
        foreach ($lignes as &$l) {
            $l['tension'] = self::niveauTension((int) $l['nb_valides'], (int) $l['capacite'], (int) $l['poches'], (int) $l['urgents']);
            $l['ratio'] = (int) $l['capacite'] > 0 ? round($l['poches'] / $l['capacite'], 2) : 0;
        }
        unset($l);
        return $lignes;
    }

    /**
     * Niveau de tension d'une adresse (ratio = poches demandées / capacité d'accueil par jour) :
     *   non_couvert : aucun centre validé
     *   critique    : au moins un besoin urgent ET ratio >= 1
     *   tendu       : au moins un besoin urgent OU ratio >= 1
     *   stable      : les autres cas
     */
    public static function niveauTension($nbValides, $capacite, $poches, $urgents)
    {
        if ($nbValides === 0) {
            return 'non_couvert';
        }
        $forteDemande = $poches > 0 && $poches >= $capacite;
        if ($urgents > 0 && $forteDemande) {
            return 'critique';
        }
        if ($urgents > 0 || $forteDemande) {
            return 'tendu';
        }
        return 'stable';
    }

    // ------------------------------------------------------------------
    // Contrôle de saisie serveur (règles métiers simples)
    // ------------------------------------------------------------------

    /** $id : null à l'ajout, identifiant de la ligne à la modification. */
    public function valider($adresse, $id = null)
    {
        $g = $adresse;
        $erreurs = [];

        if (mb_strlen($g->getName()) < 5 || mb_strlen($g->getName()) > 80) {
            $erreurs[] = 'Adresse physique : 5 à 80 caractères.';
        }

        if (!preg_match('/^[0-9]{4}$/', $g->getCode())) {
            $erreurs[] = 'Code postal : exactement 4 chiffres (ex. 1008).';
        }

        if (!ctype_digit($g->getVilleId()) || (int) $g->getVilleId() < 1 || !$this->villeExiste((int) $g->getVilleId())) {
            $erreurs[] = 'Ville : sélectionnez une ville valide.';
        }

        if (!array_key_exists($g->getRegion(), labels()['region'])) {
            $erreurs[] = 'Région : valeur invalide.';
        }

        return array_merge($erreurs, self::erreursPosition($g->getLatitude(), $g->getLongitude()));
    }

    private function villeExiste($id)
    {
        try {
            $q = config::getConnexion()->prepare('SELECT COUNT(*) FROM villes WHERE id = :id');
            $q->execute(['id' => $id]);
            return (int) $q->fetchColumn() === 1;
        } catch (PDOException $e) { error_log($e->getMessage()); return false; }
    }

    /** Coordonnées GPS : les deux ou aucune, et situées en Tunisie. Utilisé aussi par CentreC. */
    public static function erreursPosition($latitude, $longitude)
    {
        if ($latitude === '' && $longitude === '') {
            return [];
        }
        if ($latitude === '' || $longitude === '') {
            return ['Position GPS : saisissez la latitude ET la longitude (ou aucune des deux).'];
        }
        $erreurs = [];
        if (!is_numeric($latitude) || $latitude < 30.2 || $latitude > 37.6) {
            $erreurs[] = 'Latitude : valeur entre 30.2 et 37.6 (territoire tunisien).';
        }
        if (!is_numeric($longitude) || $longitude < 7.5 || $longitude > 11.6) {
            $erreurs[] = 'Longitude : valeur entre 7.5 et 11.6 (territoire tunisien).';
        }
        return $erreurs;
    }

    private function total()
    {
        $db = config::getConnexion();
        try {
            return (int) $db->query('SELECT COUNT(*) FROM adresses')->fetchColumn();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 0;
        }
    }

    /** Unicité d'une colonne. Le nom de colonne vient d'une liste blanche, jamais de l'utilisateur. */
    private function existe($colonne, $valeur, $idExclu)
    {
        if (!in_array($colonne, ['name'], true)) {
            return false;
        }
        $db = config::getConnexion();
        try {
            $query = $db->prepare("SELECT COUNT(*) FROM adresses WHERE $colonne = :v AND id <> :id");
            $query->execute(['v' => $valeur, 'id' => (int) $idExclu]);
            return (int) $query->fetchColumn() > 0;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false; // la contrainte UNIQUE de la base reste le dernier rempart
        }
    }
}
