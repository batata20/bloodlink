<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/Centre.php';
require_once __DIR__ . '/AdresseC.php';

/**
 * Contrôleur des centres : CRUD (Chap. 6), jointures (Chap. 7) et règles métiers.
 * Aucun affichage ici : les méthodes renvoient des données aux vues.
 */
class CentreC
{
    /** Cycle de vie d'un centre : statut actuel => statuts autorisés. */
    private const TRANSITIONS = [
        'pending'   => ['validated', 'banned'],
        'validated' => ['suspended', 'banned'],
        'suspended' => ['validated', 'banned'],
        'banned'    => ['validated'],
    ];

    public const CAPACITE_MAX = 500;
    public const AMPLITUDE_MIN_MINUTES = 120;

    /** Pour chaque groupe d'un DONNEUR : les groupes des receveurs compatibles (globules rouges). */
    private const COMPATIBILITE = [
        'O-'  => ['O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+'],
        'O+'  => ['O+', 'A+', 'B+', 'AB+'],
        'A-'  => ['A-', 'A+', 'AB-', 'AB+'],
        'A+'  => ['A+', 'AB+'],
        'B-'  => ['B-', 'B+', 'AB-', 'AB+'],
        'B+'  => ['B+', 'AB+'],
        'AB-' => ['AB-', 'AB+'],
        'AB+' => ['AB+'],
    ];

    /** Poids d'un besoin selon son urgence (classement des centres recommandés). */
    private const POIDS_URGENCE = ['urgent' => 3, 'medium' => 2, 'low' => 1];

    // ------------------------------------------------------------------
    // CRUD
    // ------------------------------------------------------------------

    /** Règle métier : un nouveau centre est TOUJOURS « en attente », quoi que contienne le formulaire. */
    /**
     * Crée obligatoirement l'adresse et le centre ensemble.
     * La transaction évite toute adresse orpheline si l'insertion du centre échoue.
     */
    public function addCentreAvecAdresse($centre, $adresse)
    {
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            // Autorisation limitée à cette connexion et à cette transaction :
            // le trigger SQL refuse les insertions d'adresses indépendantes.
            $db->exec('SET @bloodlink_relation_write = 1');
            $adresseId = (new AdresseC())->insererDansTransaction($db, $adresse);
            $centre->setAdresseId($adresseId);
            $centre->setAddress($adresse->getName());
            $centre->setPostalCode($adresse->getCode());

            $sql = "INSERT INTO centres (name, address, phone, email, capacity, opening_time, closing_time,
                                         latitude, longitude, status, adresse_id, postal_code)
                    VALUES (:name, :address, :phone, :email, :capacity, :opening_time, :closing_time,
                            :latitude, :longitude, 'pending', :adresse_id, :postal_code)";
            $query = $db->prepare($sql);
            $query->execute($this->parametres($centre));
            $db->exec('SET @bloodlink_relation_write = 0');
            $db->commit();
            return true;
        } catch (Throwable $e) {
            // La variable de session n'est pas transactionnelle : toujours la réinitialiser.
            try { $db->exec('SET @bloodlink_relation_write = 0'); } catch (Throwable $ignored) {}
            if ($db->inTransaction()) $db->rollBack();
            error_log($e->getMessage());
            return false;
        }
    }

    /** Ancien point d'entrée : la création sans adresse est désormais refusée. */
    public function addCentre($centre)
    {
        return false;
    }

    /** Jointure INNER JOIN : chaque centre avec le nom de son adresse. Filtres facultatifs. */
    public function listeCentres($adresse = null, $statut = null, $recherche = null, $ville = null)
    {
        $sql = "SELECT c.*, g.name AS adresse
                FROM centres c
                INNER JOIN adresses g ON g.id = c.adresse_id
                WHERE 1 = 1";
        $params = [];
        if ($adresse) {
            $sql .= ' AND g.id = :g';
            $params['g'] = $adresse;
        }
        if ($ville) {
            // filtre par gouvernorat (table villes)
            $sql .= ' AND g.ville_id = :v';
            $params['v'] = $ville;
        }
        if ($statut) {
            $sql .= ' AND c.status = :s';
            $params['s'] = $statut;
        }
        if (is_string($recherche) && trim($recherche) !== '') {
            $sql .= ' AND (c.name LIKE :q1 OR c.address LIKE :q2 OR c.postal_code LIKE :q3 OR g.name LIKE :q4)';
            $motif = '%' . addcslashes(trim($recherche), '%_\\') . '%';
            $params['q1'] = $motif;
            $params['q2'] = $motif;
            $params['q3'] = $motif;
            $params['q4'] = $motif;
        }
        $sql .= ' ORDER BY c.name';
        return $this->lignes($sql, $params);
    }

    public function getCentre($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare("SELECT * FROM centres WHERE id = :id");
            $query->bindValue(':id', (int) $id, PDO::PARAM_INT);
            $query->execute();
            $ligne = $query->fetch();
            return $ligne ? $ligne : null;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    /** Le statut n'est volontairement PAS modifiable ici : il ne change que par changerStatut(). */
    public function updateCentre($centre, $id, $adresse = null)
    {
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            $courant = $db->prepare('SELECT adresse_id FROM centres WHERE id = :id FOR UPDATE');
            $courant->execute(['id' => (int) $id]);
            $adresseId = $courant->fetchColumn();
            if (!$adresseId) throw new RuntimeException('Centre ou adresse liée introuvable.');

            if ($adresse !== null) {
                (new AdresseC())->modifierDansTransaction($db, $adresse, (int) $adresseId);
                $centre->setAddress($adresse->getName());
                $centre->setPostalCode($adresse->getCode());
                $centre->setAdresseId((int) $adresseId);
            }

            $sql = "UPDATE centres SET name = :name, address = :address, phone = :phone, email = :email,
                           capacity = :capacity, opening_time = :opening_time, closing_time = :closing_time,
                           latitude = :latitude, longitude = :longitude, postal_code = :postal_code
                    WHERE id = :id";
            $query = $db->prepare($sql);
            $params = $this->parametres($centre);
            unset($params['adresse_id']);
            $query->execute($params + ['id' => (int) $id]);
            $db->commit();
            return true;
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log($e->getMessage());
            return false;
        }
    }

    /** Refuse la suppression tant que raisonsBlocageSuppression() renvoie quelque chose. */
    public function deleteCentre($id)
    {
        if ($this->raisonsBlocageSuppression($id)) return false;
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            // Le trigger interdit les suppressions directes qui laisseraient une adresse orpheline.
            $db->exec('SET @bloodlink_relation_write = 1');
            $q = $db->prepare('SELECT adresse_id FROM centres WHERE id = :id FOR UPDATE');
            $q->execute(['id' => (int) $id]);
            $adresseId = $q->fetchColumn();
            if (!$adresseId) { $db->rollBack(); return false; }

            $q = $db->prepare('DELETE FROM centres WHERE id = :id');
            $q->execute(['id' => (int) $id]);
            if ($q->rowCount() !== 1) throw new RuntimeException('Suppression du centre impossible.');

            // L'adresse est dépendante du centre : elle est supprimée dans la même transaction.
            $q = $db->prepare('DELETE FROM adresses WHERE id = :id');
            $q->execute(['id' => (int) $adresseId]);
            if ($q->rowCount() !== 1) throw new RuntimeException('Suppression de l’adresse liée impossible.');
            $db->exec('SET @bloodlink_relation_write = 0');
            $db->commit();
            return true;
        } catch (Throwable $e) {
            try { $db->exec('SET @bloodlink_relation_write = 0'); } catch (Throwable $ignored) {}
            if ($db->inTransaction()) $db->rollBack();
            error_log($e->getMessage());
            return false;
        }
    }

    private function parametres($centre)
    {
        return [
            'name' => $centre->getName(),
            'address' => $centre->getAddress(),
            'phone' => $centre->getPhone(),
            'email' => $centre->getEmail() === '' ? null : $centre->getEmail(),
            'capacity' => (int) $centre->getCapacity(),
            'opening_time' => $centre->getOpeningTime(),
            'closing_time' => $centre->getClosingTime(),
            'latitude' => $centre->getLatitude() === '' ? null : $centre->getLatitude(),
            'longitude' => $centre->getLongitude() === '' ? null : $centre->getLongitude(),
            'adresse_id' => $centre->getAdresseId(),
            'postal_code' => $centre->getPostalCode(),
        ];
    }

    private function lignes($sql, array $params = [])
    {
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

    // ------------------------------------------------------------------
    // Règles métiers : cycle de vie et protection des données liées
    // ------------------------------------------------------------------

    /** Éléments manquants pour pouvoir valider un centre (tableau vide = dossier complet). */
    public static function elementsManquants(array $c)
    {
        $manquants = [];
        if (trim((string) ($c['address'] ?? '')) === '') {
            $manquants[] = 'adresse';
        }
        if (!preg_match('/^[0-9]{4}$/', (string) ($c['postal_code'] ?? ''))) {
            $manquants[] = 'code postal';
        }
        if (trim((string) ($c['phone'] ?? '')) === '') {
            $manquants[] = 'téléphone';
        }
        return $manquants;
    }

    public static function transitionsPossibles($statut)
    {
        return self::TRANSITIONS[$statut] ?? [];
    }

    /** Change le statut en appliquant les règles. Renvoie la liste des erreurs (vide = succès). */
    public function changerStatut($id, $nouveau)
    {
        $centre = $this->getCentre($id);
        if (!$centre) {
            return ['Centre introuvable.'];
        }
        if (!in_array($nouveau, self::transitionsPossibles($centre['status']), true)) {
            return ['Changement de statut non autorisé.'];
        }
        if ($nouveau === 'validated') {
            $manquants = self::elementsManquants($centre);
            if ($manquants) {
                return ['Validation impossible, dossier incomplet : ' . implode(', ', $manquants) . '.'];
            }
        }
        if ($nouveau === 'suspended') {
            $n = $this->nbReservationsAVenir($id);
            if ($n !== 0) {
                return [$n > 0
                    ? "Suspension impossible : $n réservation(s) à venir. Annulez-les ou refusez-les d'abord."
                    : 'Suspension impossible : les réservations n\'ont pas pu être vérifiées.'];
            }
        }
        $db = config::getConnexion();
        try {
            // La condition sur l'ancien statut évite d'écraser un changement fait entre-temps.
            $query = $db->prepare('UPDATE centres SET status = :nouveau WHERE id = :id AND status = :ancien');
            $query->execute(['nouveau' => $nouveau, 'id' => $id, 'ancien' => $centre['status']]);
            return $query->rowCount() > 0 ? [] : ['Le statut a changé entre-temps. Rechargez la page.'];
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return ['Enregistrement impossible.'];
        }
    }

    /**
     * Compte des lignes liées dans les tables des AUTRES modules.
     * Table absente (version « module seul ») : 0. Toute autre erreur : -1, ce qui bloque l'action.
     */
    private function compter($sql, array $params)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            return (int) $query->fetchColumn();
        } catch (PDOException $e) {
            if ($e->getCode() === '42S02') {
                return 0;
            }
            error_log($e->getMessage());
            return -1;
        }
    }

    public function nbReservationsAVenir($id)
    {
        return $this->compter(
            "SELECT COUNT(*) FROM reservations
             WHERE centre_id = :id AND donation_date >= :jour AND status IN ('pending', 'confirmed')",
            ['id' => $id, 'jour' => self::maintenant()->format('Y-m-d')]
        );
    }

    /**
     * La base supprimerait en cascade les réservations et les campagnes (ON DELETE CASCADE) :
     * on l'empêche pour ne pas détruire les données des autres modules. Il faut suspendre le centre.
     */
    public function raisonsBlocageSuppression($id)
    {
        $controles = [
            'réservation(s)' => 'SELECT COUNT(*) FROM reservations WHERE centre_id = :id',
            'campagne(s)' => 'SELECT COUNT(*) FROM campaigns WHERE centre_id = :id',
            'compte(s) du personnel' => 'SELECT COUNT(*) FROM users WHERE centre_id = :id',
        ];
        $raisons = [];
        foreach ($controles as $libelle => $sql) {
            $n = $this->compter($sql, ['id' => $id]);
            if ($n > 0) {
                $raisons[] = "$n $libelle";
            } elseif ($n < 0) {
                $raisons[] = "vérification impossible ($libelle)";
            }
        }
        return $raisons;
    }

    // ------------------------------------------------------------------
    // Contrôle de saisie serveur (règles métiers simples)
    // ------------------------------------------------------------------

    /**
     * $id : null à l'ajout. Pour une modification, $centre->getStatus() doit contenir
     * le statut lu EN BASE (un centre validé doit garder un dossier complet).
     */
    public function valider($centre, $id = null, $verifierAdresseLiee = true)
    {
        $c = $centre;
        $erreurs = [];
        $adresseLiee = $verifierAdresseLiee && $c->getAdresseId() ? (new AdresseC())->getAdresse($c->getAdresseId()) : null;
        if ($adresseLiee) {
            $c->setAddress($adresseLiee['name']);
            $c->setPostalCode($adresseLiee['code']);
        }
        $longueur = mb_strlen($c->getName());

        if ($c->getName() === '') {
            $erreurs[] = 'Nom est obligatoire.';
        } elseif ($longueur < 5 || $longueur > 120 || !preg_match('/\p{L}/u', $c->getName())) {
            $erreurs[] = 'Nom : 5 à 120 caractères, dont des lettres.';
        } elseif ($this->existe('name', $c->getName(), $id)) {
            $erreurs[] = 'Nom : un centre porte déjà ce nom.';
        }

        if (mb_strlen($c->getAddress()) < 5 || mb_strlen($c->getAddress()) > 255) {
            $erreurs[] = 'Adresse : obligatoire, 5 à 255 caractères.';
        }

        if (!preg_match('/^[234579][0-9] [0-9]{3} [0-9]{3}$/', $c->getPhone())) {
            $erreurs[] = 'Téléphone : numéro tunisien à 8 chiffres (ex. 71 234 567).';
        } elseif ($this->existe('phone', $c->getPhone(), $id)) {
            $erreurs[] = 'Téléphone : ce numéro appartient déjà à un autre centre.';
        }

        if ($c->getEmail() !== '') {
            if (!filter_var($c->getEmail(), FILTER_VALIDATE_EMAIL) || mb_strlen($c->getEmail()) > 150) {
                $erreurs[] = 'E-mail : adresse invalide.';
            } elseif ($this->existe('email', $c->getEmail(), $id)) {
                $erreurs[] = 'E-mail : cette adresse appartient déjà à un autre centre.';
            }
        }

        $capacite = (string) $c->getCapacity();
        if (!ctype_digit($capacite) || (int) $capacite < 1 || (int) $capacite > self::CAPACITE_MAX) {
            $erreurs[] = 'Capacité : nombre entier entre 1 et ' . self::CAPACITE_MAX . ' donneurs par jour.';
        }

        $ouverture = self::minutes($c->getOpeningTime());
        $fermeture = self::minutes($c->getClosingTime());
        if ($ouverture === null || $fermeture === null) {
            $erreurs[] = 'Horaires : heure d\'ouverture et heure de fermeture obligatoires (HH:MM).';
        } elseif ($fermeture - $ouverture < self::AMPLITUDE_MIN_MINUTES) {
            $erreurs[] = 'Horaires : la fermeture doit être au moins 2 heures après l\'ouverture.';
        }

        $erreurs = array_merge($erreurs, AdresseC::erreursPosition($c->getLatitude(), $c->getLongitude()));

        if (!preg_match('/^[0-9]{4}$/', $c->getPostalCode())) {
            $erreurs[] = 'Code postal : saisissez un code postal tunisien à 4 chiffres.';
        }
        if ($verifierAdresseLiee && (!$c->getAdresseId() || !(new AdresseC())->getAdresse($c->getAdresseId()))) {
            $erreurs[] = 'Adresse : choisissez une adresse physique existante et non déjà affectée à un autre centre.';
        }

        if ($id !== null && $c->getStatus() === 'validated' && self::elementsManquants($c->toArray())) {
            $erreurs[] = 'Un centre validé doit garder un dossier complet : '
                . implode(', ', self::elementsManquants($c->toArray())) . ' à renseigner.';
        }
        return $erreurs;
    }

    private static function minutes($heure)
    {
        if (!preg_match('/^([01][0-9]|2[0-3]):([0-5][0-9])$/', (string) $heure, $m)) {
            return null;
        }
        return (int) $m[1] * 60 + (int) $m[2];
    }

    private function existe($colonne, $valeur, $idExclu)
    {
        if (!in_array($colonne, ['name', 'phone', 'email'], true)) {
            return false;
        }
        $db = config::getConnexion();
        try {
            $query = $db->prepare("SELECT COUNT(*) FROM centres WHERE $colonne = :v AND id <> :id");
            $query->execute(['v' => $valeur, 'id' => (int) $idExclu]);
            return (int) $query->fetchColumn() > 0;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    // ------------------------------------------------------------------
    // Méthodes utilisées par les autres modules (signatures conservées)
    // ------------------------------------------------------------------

    public function options()
    {
        return $this->lignes("SELECT id, name AS label FROM centres ORDER BY label");
    }

    public function centresValides($adresse = null)
    {
        $centres = $this->listeCentres($adresse, 'validated');
        usort($centres, fn($a, $b) => [$a['adresse'], $a['name']] <=> [$b['adresse'], $b['name']]);
        return $centres;
    }

    public function estValide($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare("SELECT COUNT(*) FROM centres WHERE id = :id AND status = 'validated'");
            $query->execute(['id' => $id]);
            return (int) $query->fetchColumn() > 0;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /**
     * Prête pour le module 5 (réservations) : places encore libres à une date donnée,
     * selon la capacité du centre. Renvoie 0 si le centre n'est pas validé ou en cas de doute.
     */
    public function placesRestantes($idCentre, $date)
    {
        $centre = $this->getCentre($idCentre);
        if (!$centre || $centre['status'] !== 'validated') {
            return 0;
        }
        $prises = $this->compter(
            "SELECT COUNT(*) FROM reservations
             WHERE centre_id = :id AND donation_date = :d AND status IN ('pending', 'confirmed')",
            ['id' => $idCentre, 'd' => $date]
        );
        return $prises < 0 ? 0 : max(0, (int) $centre['capacity'] - $prises);
    }

    // ------------------------------------------------------------------
    // Métier avancé : recherche, compatibilité sanguine, proximité, horaires
    // ------------------------------------------------------------------

    public static function maintenant()
    {
        return new DateTime('now', new DateTimeZone('Africa/Tunis'));
    }

    /** Le centre est-il dans ses heures d'ouverture ? (les jours fériés ne sont pas gérés) */
    public static function estDansLesHoraires(array $centre, ?DateTime $quand = null)
    {
        $quand = $quand ?? self::maintenant();
        $heure = self::minutes($quand->format('H:i'));
        $debut = self::minutes(substr((string) $centre['opening_time'], 0, 5));
        $fin = self::minutes(substr((string) $centre['closing_time'], 0, 5));
        return $debut !== null && $fin !== null && $heure >= $debut && $heure < $fin;
    }

    public static function receveursCompatibles($groupeDonneur)
    {
        return self::COMPATIBILITE[$groupeDonneur] ?? [];
    }

    /** Distance en kilomètres à vol d'oiseau (formule de Haversine). */
    public static function distanceKm($lat1, $lon1, $lat2, $lon2)
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        return 6371 * 2 * asin(min(1, sqrt($a)));
    }

    /**
     * Besoins (poches > 0) des centres validés auxquels ce donneur peut répondre,
     * regroupés par centre : [centre_id => ['score' => n, 'groupes' => ['A+', ...]]].
     */
    public function besoinsCompatibles($groupeDonneur)
    {
        $receveurs = self::receveursCompatibles($groupeDonneur);
        if (!$receveurs) {
            return [];
        }
        $marqueurs = implode(',', array_fill(0, count($receveurs), '?')); // marqueurs positionnels
        $sql = "SELECT n.centre_id, n.blood_group, n.urgency, n.quantity
                FROM needs n
                INNER JOIN centres c ON c.id = n.centre_id
                WHERE c.status = 'validated' AND n.quantity > 0 AND n.blood_group IN ($marqueurs)";
        $resultat = [];
        foreach ($this->lignes($sql, $receveurs) as $b) {
            $id = (int) $b['centre_id'];
            $resultat[$id] = $resultat[$id] ?? ['score' => 0, 'groupes' => []];
            $resultat[$id]['score'] += (self::POIDS_URGENCE[$b['urgency']] ?? 1) * (int) $b['quantity'];
            $resultat[$id]['groupes'][] = $b['blood_group'];
        }
        return $resultat;
    }

    /**
     * Recherche du Front Office (centres validés uniquement).
     * Filtres : adresse, region, q (nom ou adresse), groupe (du donneur), lat + lng (position).
     * Tri : par distance si une position est fournie, sinon par score de besoin si un groupe est
     * choisi, sinon par adresse puis nom.
     */
    public function rechercherCentres(array $filtres = [])
    {
        $sql = "SELECT c.*, g.name AS adresse, g.region,
                       g.latitude AS adresse_lat, g.longitude AS adresse_lng
                FROM centres c
                INNER JOIN adresses g ON g.id = c.adresse_id
                WHERE c.status = 'validated'";
        $params = [];
        if (!empty($filtres['adresse'])) {
            $sql .= ' AND g.id = :g';
            $params['g'] = (int) $filtres['adresse'];
        }
        if (!empty($filtres['postal_code'])) {
            $sql .= ' AND c.postal_code = :postal_code';
            $params['postal_code'] = $filtres['postal_code'];
        }
        if (!empty($filtres['region'])) {
            $sql .= ' AND g.region = :r';
            $params['r'] = $filtres['region'];
        }
        if (($filtres['q'] ?? '') !== '') {
            $sql .= ' AND (c.name LIKE :q1 OR c.address LIKE :q2 OR c.postal_code LIKE :q3)';
            $motif = '%' . addcslashes($filtres['q'], '%_\\') . '%';
            $params['q1'] = $motif;
            $params['q2'] = $motif;
            $params['q3'] = $motif;
        }
        $sql .= ' ORDER BY g.name, c.name';
        $centres = $this->lignes($sql, $params);

        $groupe = $filtres['groupe'] ?? null;
        if ($groupe === 'unknown') { $groupe = null; }
        $compatibles = $groupe ? $this->besoinsCompatibles($groupe) : [];
        $position = isset($filtres['lat'], $filtres['lng']);
        $resultat = [];

        foreach ($centres as $c) {
            if ($groupe && !isset($compatibles[(int) $c['id']])) {
                continue;
            }
            $c['score'] = $compatibles[(int) $c['id']]['score'] ?? 0;
            $c['groupes_compatibles'] = $compatibles[(int) $c['id']]['groupes'] ?? [];
            $c['ouvert'] = self::estDansLesHoraires($c);
            // Un centre sans coordonnées GPS utilise celles du chef-lieu de son adresse (position
            // approximative) : tous les centres peuvent ainsi être placés sur la carte et comparés.
            $c['position_approx'] = false;
            if (($c['latitude'] === null || $c['longitude'] === null)
                && $c['adresse_lat'] !== null && $c['adresse_lng'] !== null) {
                $c['latitude'] = $c['adresse_lat'];
                $c['longitude'] = $c['adresse_lng'];
                $c['position_approx'] = true;
            }
            $c['distance'] = ($position && $c['latitude'] !== null && $c['longitude'] !== null)
                ? round(self::distanceKm($filtres['lat'], $filtres['lng'], $c['latitude'], $c['longitude']), 1)
                : null;
            $resultat[] = $c;
        }

        if ($position) {
            // les centres sans coordonnées passent à la fin
            usort($resultat, fn($a, $b) => ($a['distance'] ?? PHP_INT_MAX) <=> ($b['distance'] ?? PHP_INT_MAX));
        } elseif ($groupe) {
            usort($resultat, fn($a, $b) => $b['score'] <=> $a['score']);
        }
        // « N centres les plus proches » : on garde les N premiers après le tri (1 = le plus proche).
        if (!empty($filtres['limite'])) {
            $resultat = array_slice($resultat, 0, (int) $filtres['limite']);
        }
        return $resultat;
    }

    /** Les $limite centres validés les plus proches d'un point (repli si un adresse n'en a aucun). */
    /**
     * Point de référence pour « les centres les plus proches » quand le visiteur n'a donné ni GPS
     * ni adresse géocodée : on déduit une zone de ses filtres (adresse > code postal > région).
     * Jointure adresses (chef-lieu) ; retourne ['lat', 'lng', 'label'] ou null.
     */
    public function pointReference(array $filtres)
    {
        if (!empty($filtres['adresse'])) {
            $l = $this->lignes('SELECT name, latitude, longitude FROM adresses
                                WHERE id = :id AND latitude IS NOT NULL AND longitude IS NOT NULL',
                ['id' => (int) $filtres['adresse']]);
            if ($l) {
                return ['lat' => (float) $l[0]['latitude'], 'lng' => (float) $l[0]['longitude'], 'label' => $l[0]['name']];
            }
        }
        if (!empty($filtres['postal_code'])) {
            $l = $this->lignes('SELECT name, latitude, longitude FROM adresses
                                WHERE code = :cp AND latitude IS NOT NULL AND longitude IS NOT NULL',
                ['cp' => $filtres['postal_code']]);
            if ($l) {
                return ['lat' => (float) $l[0]['latitude'], 'lng' => (float) $l[0]['longitude'], 'label' => $l[0]['name'] . ' (' . $filtres['postal_code'] . ')'];
            }
            $l = $this->lignes("SELECT AVG(COALESCE(c.latitude, g.latitude)) AS lat, AVG(COALESCE(c.longitude, g.longitude)) AS lng
                                FROM centres c INNER JOIN adresses g ON g.id = c.adresse_id
                                WHERE c.postal_code = :cp AND c.status = 'validated'",
                ['cp' => $filtres['postal_code']]);
            if ($l && $l[0]['lat'] !== null) {
                return ['lat' => (float) $l[0]['lat'], 'lng' => (float) $l[0]['lng'], 'label' => 'code postal ' . $filtres['postal_code']];
            }
        }
        if (!empty($filtres['region'])) {
            $l = $this->lignes('SELECT AVG(latitude) AS lat, AVG(longitude) AS lng FROM adresses
                                WHERE region = :r AND latitude IS NOT NULL AND longitude IS NOT NULL',
                ['r' => $filtres['region']]);
            if ($l && $l[0]['lat'] !== null) {
                return ['lat' => (float) $l[0]['lat'], 'lng' => (float) $l[0]['lng'],
                        'label' => labels()['region'][$filtres['region']] ?? $filtres['region']];
            }
        }
        return null;
    }

    public function centresProches($lat, $lng, $limite = 3, $groupe = null)
    {
        $tous = $this->rechercherCentres(['lat' => (float) $lat, 'lng' => (float) $lng, 'groupe' => $groupe]);
        return array_slice(array_values(array_filter($tous, fn($c) => $c['distance'] !== null)), 0, $limite);
    }

    /** Besoins d'un centre (jointure needs / centres), les plus urgents d'abord. */
    public function besoinsDuCentre($id)
    {
        return $this->lignes(
            "SELECT n.* FROM needs n
             INNER JOIN centres c ON c.id = n.centre_id
             WHERE c.id = :id AND n.quantity > 0
             ORDER BY FIELD(n.urgency, 'urgent', 'medium', 'low'), n.quantity DESC",
            ['id' => $id]
        );
    }
}
