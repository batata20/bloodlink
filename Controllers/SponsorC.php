<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Sponsor.php';

class SponsorC
{
    public const MAX_LOGO = 2097152; // 2 Mio.
    private $derniereErreur = '';

    public function getDerniereErreur(): string
    {
        return $this->derniereErreur;
    }

    private function erreurEcriture(PDOException $e): bool
    {
        error_log($e->getMessage());
        $this->derniereErreur = (int) ($e->errorInfo[1] ?? 0) === 1062
            ? 'Ce nom ou cette adresse e-mail est déjà utilisé par un autre sponsor.'
            : "Enregistrement impossible. Vérifiez la connexion et la migration SQL.";
        return false;
    }

    private function parametres($sponsor): array
    {
        return [
            'name' => $sponsor->getName(),
            'email' => $sponsor->getEmail() !== '' ? $sponsor->getEmail() : null,
            'phone' => $sponsor->getPhone(),
            'sector' => $sponsor->getSector(),
            'description' => $sponsor->getDescription(),
            'address' => $sponsor->getAddress(),
            'website' => $sponsor->getWebsite(),
        ];
    }

    public function addSponsor($sponsor, ?array $logo = null)
    {
        $sql = "INSERT INTO sponsors
                (name, email, phone, sector, description, address, website, logo_data, logo_mime)
                VALUES (:name, :email, :phone, :sector, :description, :address, :website, :logo_data, :logo_mime)";
        $this->derniereErreur = '';
        try {
            $query = config::getConnexion()->prepare($sql);
            $params = $this->parametres($sponsor);
            $params['logo_data'] = $logo['data'] ?? null;
            $params['logo_mime'] = $logo['mime'] ?? null;
            $query->execute($params);
            return true;
        } catch (PDOException $e) {
            return $this->erreurEcriture($e);
        }
    }

    // La liste ne charge jamais le contenu binaire des logos.
    public function listeSponsors()
    {
        $sql = "SELECT s.id, s.name, s.email, s.phone, s.sector,
                       (s.logo_data IS NOT NULL) AS has_logo, ct.reference AS contrat
                FROM sponsors s LEFT JOIN contracts ct ON ct.sponsor_id = s.id
                ORDER BY s.name";
        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute();
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $this->derniereErreur = 'Impossible de charger les sponsors. Vérifiez la migration du module 3.';
            return [];
        }
    }

    public function getSponsor($id)
    {
        $sql = "SELECT s.id, s.name, s.email, s.phone, s.sector, s.description, s.address, s.website,
                       (s.logo_data IS NOT NULL) AS has_logo,
                       ct.id AS contract_id, ct.reference AS contrat, ct.start_date, ct.end_date, ct.amount,
                       CASE WHEN ct.status = 'active' AND ct.end_date < CURDATE()
                            THEN 'expired' ELSE ct.status END AS contract_status
                FROM sponsors s LEFT JOIN contracts ct ON ct.sponsor_id = s.id
                WHERE s.id = :id";
        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute(['id' => $id]);
            return $query->fetch() ?: null;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    public function updateSponsor($sponsor, $id, ?array $logo = null, bool $supprimerLogo = false)
    {
        $this->derniereErreur = '';
        $sql = "UPDATE sponsors SET name = :name, email = :email, phone = :phone,
                sector = :sector, description = :description, address = :address, website = :website";
        $params = $this->parametres($sponsor);
        $params['id'] = $id;
        // Sans nouveau logo ni suppression explicite, l'ancien est conservé.
        if ($logo !== null) {
            $sql .= ", logo_data = :logo_data, logo_mime = :logo_mime";
            $params['logo_data'] = $logo['data'];
            $params['logo_mime'] = $logo['mime'];
        } elseif ($supprimerLogo) {
            $sql .= ", logo_data = NULL, logo_mime = NULL";
        }
        $sql .= " WHERE id = :id";
        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute($params);
            return true;
        } catch (PDOException $e) {
            return $this->erreurEcriture($e);
        }
    }

    public function deleteSponsor($id)
    {
        $sql = "DELETE FROM sponsors WHERE id = :id AND NOT EXISTS
                (SELECT 1 FROM contracts WHERE sponsor_id = sponsors.id)";
        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute(['id' => $id]);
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
            $erreurs[] = 'Nom obligatoire.';
        } elseif (mb_strlen($c->getName()) > 120) {
            $erreurs[] = 'Nom : 120 caractères maximum.';
        }

        // Règle métier : adresse professionnelle obligatoire et unique.
        if ($c->getEmail() === '') {
            $erreurs[] = 'E-mail obligatoire.';
        } elseif (mb_strlen($c->getEmail()) > 150) {
            $erreurs[] = 'E-mail : 150 caractères maximum.';
        } elseif (!filter_var($c->getEmail(), FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = 'E-mail : adresse e-mail invalide.';
        }

        if (mb_strlen($c->getPhone()) > 30) {
            $erreurs[] = 'Téléphone : 30 caractères maximum.';
        } elseif ($c->getPhone() !== '' && !preg_match('/^[0-9 +().-]{6,30}$/', $c->getPhone())) {
            $erreurs[] = 'Téléphone : numéro de téléphone invalide.';
        }

        foreach ([
            'Secteur' => [$c->getSector(), 120],
            'Description' => [$c->getDescription(), 2000],
            'Adresse' => [$c->getAddress(), 255],
            'Site web' => [$c->getWebsite(), 255],
        ] as $label => [$valeur, $max]) {
            if (mb_strlen($valeur) > $max) {
                $erreurs[] = $label . ' : ' . $max . ' caractères maximum.';
            }
        }
        if ($c->getWebsite() !== '' && !Sponsor::siteWebValide($c->getWebsite())) {
            $erreurs[] = 'Site web : saisissez une adresse HTTP ou HTTPS complète.';
        }

        if (!$erreurs) {
            try {
                $db = config::getConnexion();
                $id = $c->getId() ?? 0;
                $q = $db->prepare('SELECT id FROM sponsors WHERE name = :name AND id <> :id');
                $q->execute(['name' => $c->getName(), 'id' => $id]);
                if ($q->fetchColumn()) {
                    $erreurs[] = 'Ce nom de sponsor existe déjà.';
                }
                // À la modification, l'adresse du sponsor lui-même reste autorisée.
                $q = $db->prepare('SELECT id FROM sponsors WHERE email = :email AND id <> :id');
                $q->execute(['email' => $c->getEmail(), 'id' => $id]);
                if ($q->fetchColumn()) {
                    $erreurs[] = 'Cette adresse e-mail est déjà utilisée par un autre sponsor.';
                }
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $erreurs[] = 'Impossible de vérifier les informations du sponsor.';
            }
        }
        return $erreurs;
    }

    /**
     * Lit uniquement une vraie image envoyée via HTTP ; jamais de chemin fourni
     * par l'utilisateur. Stockage binaire en base, aucun fichier exécutable.
     */
    public function lireLogo(array $file): ?array
    {
        $erreur = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($erreur === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($erreur !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null)
            || !is_uploaded_file($file['tmp_name'])) {
            throw new InvalidArgumentException('Logo : transfert impossible. Vérifiez la limite de 2 Mo.');
        }
        $taille = filesize($file['tmp_name']);
        if (!$taille || $taille > self::MAX_LOGO) {
            throw new InvalidArgumentException('Logo : taille maximale de 2 Mo.');
        }

        $data = file_get_contents($file['tmp_name']);
        if ($data === false || strlen($data) > self::MAX_LOGO) {
            throw new InvalidArgumentException('Logo : lecture impossible ou fichier trop grand.');
        }
        if (!class_exists('finfo')) {
            throw new InvalidArgumentException('Logo : activez l’extension PHP fileinfo.');
        }
        $info = @getimagesizefromstring($data);
        $mime = $info['mime'] ?? '';
        if (!$info || !in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)
            || (new finfo(FILEINFO_MIME_TYPE))->buffer($data) !== $mime) {
            throw new InvalidArgumentException('Logo : utilisez une véritable image PNG, JPEG ou WebP.');
        }
        if ($info[0] < 1 || $info[1] < 1 || $info[0] > 2000 || $info[1] > 2000) {
            throw new InvalidArgumentException('Logo : dimensions maximales de 2000 × 2000 pixels.');
        }
        return ['data' => $data, 'mime' => $mime];
    }

    // Les images publiques sont accessibles uniquement pour les partenariats actifs.
    public function getLogo($id, bool $public = true)
    {
        $sql = "SELECT s.logo_data, s.logo_mime FROM sponsors s";
        if ($public) {
            $sql .= " INNER JOIN contracts ct ON ct.sponsor_id = s.id";
        }
        $sql .= " WHERE s.id = :id AND s.logo_data IS NOT NULL";
        if ($public) {
            $sql .= " AND ct.status = 'active' AND ct.start_date <= CURDATE() AND ct.end_date >= CURDATE()";
        }
        $query = config::getConnexion()->prepare($sql);
        $query->execute(['id' => $id]);
        return $query->fetch() ?: null;
    }

    /** Données publiques : ni coordonnées privées, ni montants. */
    public function partenairesActifs($recherche = '')
    {
        $sql = "SELECT s.id, s.name, s.sector, s.description, s.address, s.website,
                       (s.logo_data IS NOT NULL) AS has_logo, ct.start_date, ct.end_date
                FROM sponsors s INNER JOIN contracts ct ON ct.sponsor_id = s.id
                WHERE ct.status = 'active' AND ct.start_date <= CURDATE()
                  AND ct.end_date >= CURDATE()
                  AND (s.name LIKE :nom OR s.sector LIKE :secteur)
                ORDER BY s.name";
        $query = config::getConnexion()->prepare($sql);
        $query->execute(['nom' => '%' . $recherche . '%', 'secteur' => '%' . $recherche . '%']);
        return $query->fetchAll();
    }

    public function options()
    {
        try {
            $query = config::getConnexion()->prepare("SELECT id, name AS label FROM sponsors ORDER BY label");
            $query->execute();
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }
}
