<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Gouvernorat.php';

/**
 * Contrôleur des gouvernorats : CRUD (Chap. 6), jointures (Chap. 7) et règles métiers.
 * Aucun affichage ici : les méthodes renvoient des données aux vues.
 */
class GouvernoratC
{
    /** La Tunisie compte 24 gouvernorats. */
    public const MAX_GOUVERNORATS = 24;

    // ------------------------------------------------------------------
    // CRUD
    // ------------------------------------------------------------------

    public function addGouvernorat($gouvernorat)
    {
        $sql = "INSERT INTO gouvernorats (name, code, region, latitude, longitude)
                VALUES (:name, :code, :region, :latitude, :longitude)";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($this->parametres($gouvernorat));
            return true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /** Tous les gouvernorats avec leur nombre de centres (LEFT JOIN : ceux à 0 centre restent affichés). */
    public function listeGouvernorats()
    {
        $sql = "SELECT g.*, COUNT(c.id) AS nb_centres
                FROM gouvernorats g
                LEFT JOIN centres c ON c.gouvernorat_id = g.id
                GROUP BY g.id, g.name, g.code, g.region, g.latitude, g.longitude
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

    public function getGouvernorat($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare("SELECT * FROM gouvernorats WHERE id = :id");
            $query->bindValue(':id', (int) $id, PDO::PARAM_INT);
            $query->execute();
            $ligne = $query->fetch();
            return $ligne ? $ligne : null;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    public function updateGouvernorat($gouvernorat, $id)
    {
        $sql = "UPDATE gouvernorats
                SET name = :name, code = :code, region = :region, latitude = :latitude, longitude = :longitude
                WHERE id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($this->parametres($gouvernorat) + ['id' => $id]);
            return true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /** Règle métier : un gouvernorat qui contient des centres ne peut pas être supprimé. */
    public function deleteGouvernorat($id)
    {
        if ($this->nbCentres($id) !== 0) {
            return false;
        }
        $db = config::getConnexion();
        try {
            $query = $db->prepare("DELETE FROM gouvernorats WHERE id = :id");
            $query->execute(['id' => $id]);
            return $query->rowCount() > 0;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    private function parametres($gouvernorat)
    {
        return [
            'name' => $gouvernorat->getName(),
            'code' => $gouvernorat->getCode(),
            'region' => $gouvernorat->getRegion(),
            'latitude' => $gouvernorat->getLatitude() === '' ? null : $gouvernorat->getLatitude(),
            'longitude' => $gouvernorat->getLongitude() === '' ? null : $gouvernorat->getLongitude(),
        ];
    }

    public function options()
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare("SELECT id, name AS label FROM gouvernorats ORDER BY label");
            $query->execute();
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    // ------------------------------------------------------------------
    // Jointure (atelier du Chapitre 7 : « Genre / Album » devient « Gouvernorat / Centre »)
    // ------------------------------------------------------------------

    /** Les centres d'un gouvernorat donné (INNER JOIN sur la clé étrangère). */
    public function afficherCentres($idGouvernorat)
    {
        $sql = "SELECT c.*, g.name AS gouvernorat
                FROM centres c
                INNER JOIN gouvernorats g ON g.id = c.gouvernorat_id
                WHERE g.id = :id
                ORDER BY c.name";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $idGouvernorat]);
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
            $query = $db->prepare("SELECT COUNT(*) FROM centres WHERE gouvernorat_id = :id");
            $query->execute(['id' => $id]);
            return (int) $query->fetchColumn();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return -1;
        }
    }

    // ------------------------------------------------------------------
    // Métier avancé : couverture et indice de tension par gouvernorat
    // ------------------------------------------------------------------

    /**
     * Une ligne par gouvernorat : centres validés, capacité par jour, poches demandées, besoins urgents.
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
                FROM gouvernorats g
                LEFT JOIN centres c ON c.gouvernorat_id = g.id AND c.status = 'validated'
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
     * Niveau de tension d'un gouvernorat (ratio = poches demandées / capacité d'accueil par jour) :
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
        $forteDemande = $capacite > 0 && $poches / $capacite >= 1;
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
    public function valider($gouvernorat, $id = null)
    {
        $g = $gouvernorat;
        $erreurs = [];

        if ($id === null && $this->total() >= self::MAX_GOUVERNORATS) {
            $erreurs[] = 'La Tunisie compte ' . self::MAX_GOUVERNORATS . ' gouvernorats : ajout impossible.';
        }

        if ($g->getName() === '') {
            $erreurs[] = 'Nom est obligatoire.';
        } elseif (!preg_match("/^\p{L}[\p{L} '\-]{2,79}$/u", $g->getName())) {
            $erreurs[] = 'Nom : 3 à 80 caractères (lettres, espaces, apostrophes et tirets).';
        } elseif ($this->existe('name', $g->getName(), $id)) {
            $erreurs[] = 'Nom : ce gouvernorat existe déjà.';
        }

        if (!preg_match('/^[A-Z]{3}$/', $g->getCode())) {
            $erreurs[] = 'Code : exactement 3 lettres (ex. TUN).';
        } elseif ($this->existe('code', $g->getCode(), $id)) {
            $erreurs[] = 'Code : ce code est déjà utilisé.';
        }

        if (!array_key_exists($g->getRegion(), labels()['region'])) {
            $erreurs[] = 'Région : valeur invalide.';
        }

        return array_merge($erreurs, self::erreursPosition($g->getLatitude(), $g->getLongitude()));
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
            return (int) $db->query('SELECT COUNT(*) FROM gouvernorats')->fetchColumn();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 0;
        }
    }

    /** Unicité d'une colonne. Le nom de colonne vient d'une liste blanche, jamais de l'utilisateur. */
    private function existe($colonne, $valeur, $idExclu)
    {
        if (!in_array($colonne, ['name', 'code'], true)) {
            return false;
        }
        $db = config::getConnexion();
        try {
            $query = $db->prepare("SELECT COUNT(*) FROM gouvernorats WHERE $colonne = :v AND id <> :id");
            $query->execute(['v' => $valeur, 'id' => (int) $idExclu]);
            return (int) $query->fetchColumn() > 0;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false; // la contrainte UNIQUE de la base reste le dernier rempart
        }
    }
}
