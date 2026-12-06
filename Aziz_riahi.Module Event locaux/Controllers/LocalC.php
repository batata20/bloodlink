<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Local.php';

class LocalC
{
    const DOSSIER_PHOTOS = __DIR__ . '/../uploads/locaux/';
    const TAILLE_MAX_PHOTO = 2097152; // 2 Mo

    public function addLocal($local)
    {
        $sql = "INSERT INTO locals (name, address, capacity, status, photo)
                VALUES (:name, :address, :capacity, :status, :photo)";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'name' => $local->getName(),
                'address' => $local->getAddress(),
                'capacity' => (int) $local->getCapacity(),
                'status' => $local->getStatus(),
                'photo' => $local->getPhoto(),
            ]);
            return true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /** Liste des locaux avec le nombre d'événements prévus (LEFT JOIN : les locaux sans événement restent listés). */
    public function listeLocaux()
    {
        $sql = "SELECT l.*, COUNT(e.id) AS nb_evenements
                FROM locals l
                LEFT JOIN evenements e ON e.local_id = l.id
                GROUP BY l.id
                ORDER BY l.name";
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

    public function getLocal($id)
    {
        $sql = "SELECT * FROM locals WHERE id = :id";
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

    public function updateLocal($local, $id)
    {
        $sql = "UPDATE locals SET name = :name, address = :address, capacity = :capacity,
                status = :status, photo = :photo WHERE id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'name' => $local->getName(),
                'address' => $local->getAddress(),
                'capacity' => (int) $local->getCapacity(),
                'status' => $local->getStatus(),
                'photo' => $local->getPhoto(),
                'id' => $id,
            ]);
            return true;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    /** Refuse de supprimer un local qui accueille encore des événements. */
    public function deleteLocal($id)
    {
        $sql = "DELETE FROM locals WHERE id = :id
                AND NOT EXISTS (SELECT 1 FROM evenements WHERE local_id = locals.id)";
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

    public function valider($local)
    {
        $erreurs = [];

        if ($local->getName() === '') {
            $erreurs[] = "Nom est obligatoire.";
        } elseif (mb_strlen($local->getName()) < 3 || mb_strlen($local->getName()) > 120) {
            $erreurs[] = "Nom : entre 3 et 120 caractères.";
        }

        if ($local->getAddress() === '') {
            $erreurs[] = "Adresse est obligatoire.";
        } elseif (mb_strlen($local->getAddress()) < 5 || mb_strlen($local->getAddress()) > 255) {
            $erreurs[] = "Adresse : entre 5 et 255 caractères.";
        }

        $capacite = $local->getCapacity();
        if ($capacite === '') {
            $erreurs[] = "Capacité est obligatoire.";
        } elseif (!ctype_digit((string) $capacite) || (int) $capacite < 1 || (int) $capacite > 100000) {
            $erreurs[] = "Capacité : nombre entier entre 1 et 100000.";
        }

        if (!array_key_exists($local->getStatus(), labels()['local'])) {
            $erreurs[] = "Statut invalide.";
        }

        if (!$erreurs) {
            $q = config::getConnexion()->prepare('SELECT id FROM locals WHERE name = :name AND id <> :id');
            $q->execute(['name' => $local->getName(), 'id' => $local->getId() ?? 0]);
            if ($q->fetchColumn()) {
                $erreurs[] = 'Ce nom de local existe déjà.';
            }
        }
        return $erreurs;
    }

    /** Liste pour les menus déroulants (formulaire d'un événement). */
    public function options()
    {
        $sql = "SELECT id, name, address, status FROM locals ORDER BY name";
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

    /**
     * Pièce jointe : enregistre la photo envoyée par le formulaire.
     * Retourne [nom_du_fichier|null, message_d_erreur|null]. Aucun fichier envoyé : [null, null].
     */
    public function televerserPhoto($fichier)
    {
        if (!is_array($fichier) || ($fichier['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        if ($fichier['error'] !== UPLOAD_ERR_OK) {
            return [null, "Photo : erreur lors de l'envoi du fichier."];
        }
        if ($fichier['size'] > self::TAILLE_MAX_PHOTO) {
            return [null, 'Photo : 2 Mo maximum.'];
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($extensions[$mime])) {
            return [null, 'Photo : formats acceptés JPG, PNG ou WEBP.'];
        }
        if (!is_dir(self::DOSSIER_PHOTOS)) {
            mkdir(self::DOSSIER_PHOTOS, 0775, true);
        }
        $nom = 'local_' . bin2hex(random_bytes(8)) . '.' . $extensions[$mime];
        if (!move_uploaded_file($fichier['tmp_name'], self::DOSSIER_PHOTOS . $nom)) {
            return [null, "Photo : enregistrement impossible sur le serveur."];
        }
        return [$nom, null];
    }

    public function supprimerPhoto($nom)
    {
        if ($nom && preg_match('/^local_[a-f0-9]{16}\.(jpg|png|webp)$/', $nom) && is_file(self::DOSSIER_PHOTOS . $nom)) {
            unlink(self::DOSSIER_PHOTOS . $nom);
        }
    }
}
